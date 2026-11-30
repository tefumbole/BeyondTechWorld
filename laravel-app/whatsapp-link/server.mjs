import './patch-baileys.mjs'
import fs from 'fs'
import http from 'http'
import path from 'path'
import { createRequire } from 'module'
import { fileURLToPath } from 'url'
import {
  makeWASocket,
  Browsers,
  DisconnectReason,
  downloadMediaMessage,
  fetchLatestBaileysVersion,
  useMultiFileAuthState,
} from '@whiskeysockets/baileys'
import pino from 'pino'
import QRCode from 'qrcode'
import {
  appendOutbox,
  backoffMs,
  claimLock,
  isProtectedPhone,
  opaqueId,
  sealCreds,
  unlinkKeepHistory,
  unsealCreds,
} from './session-store.mjs'
import { classifyHistory, historyMarkerComplete, historySyncNote } from './history-sync.mjs'
import { bundledBaileysVersion, chooseClientVersion, shouldSyncFullHistory } from './client-version.mjs'
import { findStoredMessage, mediaLimitReason, mediaMaxBytes, mediaTooLarge } from './store-lookup.mjs'
import { keepSavedName } from './name-rules.mjs'

const require = createRequire(import.meta.url)
const { downloadAndProcessHistorySyncNotification, getHistoryMsg } = require('@whiskeysockets/baileys/lib/Utils/history.js')

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../storage/app/whatsapp-link')
const tokenPath = path.join(root, 'token')
const sessionRoot = path.join(root, 'sessions')
const port = 3921
const logger = pino({ level: 'silent' })
const sessions = new Map()
const starting = new Map()

process.on('uncaughtException', (error) => {
  const message = error && error.message ? String(error.message) : String(error)
  if (message.indexOf('WebSocket was closed before the connection was established') !== -1) {
    console.error('mai ignored ws close', message.slice(0, 120))
    return
  }
  console.error('mai uncaught', message.slice(0, 240))
})
process.on('unhandledRejection', (error) => {
  const message = error && error.message ? String(error.message) : String(error)
  console.error('mai rejection', message.slice(0, 240))
})

function softEnd(sock) {
  if (!sock) return
  try {
    if (sock.ws && typeof sock.ws.removeAllListeners === 'function') {
      sock.ws.removeAllListeners('error')
      sock.ws.on('error', () => {})
    }
    sock.end(undefined)
  } catch (e) {}
}

function ensureDir(dir) {
  fs.mkdirSync(dir, { recursive: true })
}

function readToken() {
  try {
    return fs.readFileSync(tokenPath, 'utf8').trim()
  } catch (e) {
    return ''
  }
}

function tenantId(value) {
  const id = String(value || '')
  if (!/^[1-9][0-9]{0,8}$/.test(id)) {
    return ''
  }
  return id
}

function phoneKey(phone) {
  const digits = String(phone || '').replace(/\D/g, '')
  if (!/^[1-9][0-9]{7,14}$/.test(digits)) {
    return ''
  }
  return 'p' + digits
}

function sessionKey(value) {
  return opaqueId(value) || tenantId(value) || (/^p[1-9][0-9]{7,14}$/.test(String(value || '')) ? String(value) : '')
}

function emit(entry, event) {
  if (!entry || !entry.id) return
  appendOutbox(path.join(root, 'outbox'), Object.assign({ session_id: entry.id }, event))
}

const PAIR_LIFE = 90000

function presentPairCode(code) {
  const raw = String(code || '').replace(/[^A-Za-z0-9]/g, '')
  if (raw.length !== 8) return code || null
  return raw.slice(0, 4) + '-' + raw.slice(4)
}

function samePhone(expected, reported) {
  const left = String(expected || '').replace(/\D/g, '')
  const right = String(reported || '').replace(/\D/g, '')
  if (left.length < 8 || right.length < 8) {
    return true
  }
  return left.slice(-8) === right.slice(-8)
}

function publicState(entry, withQr) {
  const qr = withQr && entry.status !== 'CONNECTED' && !entry.pairing ? (entry.qr || null) : null
  const age = qr && entry.qrAt ? Math.max(0, Date.now() - entry.qrAt) : 0
  let code = presentPairCode(entry.pairing)
  let pairAge = code && entry.pairingAt ? Math.max(0, Date.now() - entry.pairingAt) : 0
  let error = entry.error || null
  if (code && pairAge >= PAIR_LIFE && entry.status !== 'CONNECTED') {
    code = null
    error = error || 'This code expired. Create a new one.'
  }
  return {
    status: entry.status,
    phone: entry.phone || null,
    qr,
    qr_age_ms: age,
    pairing_code: code,
    pairing_age_ms: code ? pairAge : 0,
    error,
  }
}

function unwrapMessage(message) {
  let current = message
  for (let i = 0; i < 6 && current; i++) {
    const wrapped = current.ephemeralMessage || current.viewOnceMessage || current.viewOnceMessageV2
      || current.viewOnceMessageV2Extension || current.documentWithCaptionMessage || current.editedMessage
    if (!wrapped || !wrapped.message) break
    current = wrapped.message
  }
  return current
}

function messageText(message) {
  message = unwrapMessage(message)
  if (!message) return ''
  if (typeof message.conversation === 'string') return message.conversation
  if (message.extendedTextMessage && message.extendedTextMessage.text) return message.extendedTextMessage.text
  if (message.imageMessage) return message.imageMessage.caption || '[image]'
  if (message.videoMessage) return message.videoMessage.caption || '[video]'
  if (message.audioMessage) return '[voice]'
  if (message.documentMessage) return message.documentMessage.caption || message.documentMessage.fileName || '[document]'
  return ''
}

function jidDigits(jid) {
  return String(jid || '').split('@')[0].split(':')[0].replace(/\D/g, '')
}

function scheduleSave(entry) {
  if (!entry || !entry.id) return
  clearTimeout(entry.saveTimer)
  entry.saveTimer = setTimeout(() => {
    try {
      fs.writeFileSync(path.join(sessionDir(entry.id), 'chats.json'), JSON.stringify({
        chats: entry.chats || {},
        inbox: (entry.inbox || []).slice(-500),
        lids: entry.lids || {},
        book: entry.book || {},
        statuses: (entry.statuses || []).slice(0, 40),
        calls: (entry.calls || []).slice(0, 80),
        generation: entry.generation || 1,
        keys: entry.keys || {},
      }))
    } catch (e) {}
  }, 400)
}

function loadSavedChats(entry) {
  try {
    const saved = JSON.parse(fs.readFileSync(path.join(sessionDir(entry.id), 'chats.json'), 'utf8'))
    entry.chats = saved && saved.chats ? saved.chats : {}
    entry.inbox = saved && Array.isArray(saved.inbox) ? saved.inbox : []
    entry.lids = saved && saved.lids ? saved.lids : {}
    entry.phoneLids = {}
    Object.keys(entry.lids).forEach((lid) => {
      if (entry.lids[lid]) entry.phoneLids[entry.lids[lid]] = lid
    })
    entry.book = saved && saved.book ? saved.book : {}
    entry.statuses = saved && Array.isArray(saved.statuses) ? saved.statuses : []
    entry.calls = saved && Array.isArray(saved.calls) ? saved.calls : []
    entry.generation = saved && saved.generation ? Number(saved.generation) : 0
    entry.keys = saved && saved.keys ? saved.keys : {}
  } catch (e) {
    if (!entry.chats) entry.chats = {}
    if (!entry.inbox) entry.inbox = []
  }
  let counted = false
  try { counted = fs.existsSync(path.join(sessionDir(entry.id), 'read-state.v1')) } catch (e) { counted = false }
  if (!counted) {
    entry.unreadReset = true
    Object.keys(entry.chats || {}).forEach((jid) => { entry.chats[jid].unread = 0 })
  }
}

function looksLikeNumber(name) {
  const digits = String(name || '').replace(/\D/g, '')
  return digits.length >= 8 && digits.length >= String(name || '').replace(/[\s+()-]/g, '').length
}

function preferName(current, next) {
  const incoming = String(next || '').trim()
  if (!incoming || looksLikeNumber(incoming)) return current || ''
  if (!current || looksLikeNumber(current)) return incoming.slice(0, 80)
  return current
}

function phoneJid(jid) {
  const id = String(jid || '').split(':')[0]
  if (id.endsWith('@s.whatsapp.net') || id.endsWith('@g.us')) return id
  return ''
}

function when(value) {
  const raw = value && value.toString ? value.toString() : value
  let n = Number(raw) || 0
  if (n > 1000000000000) n = Math.floor(n / 1000)
  return n
}

function rememberLid(entry, lid, phone) {
  const from = String(lid || '').split(':')[0]
  const to = phoneJid(phone)
  if (!from.endsWith('@lid') || !to) return
  if (!entry.lids) entry.lids = {}
  if (!entry.phoneLids) entry.phoneLids = {}
  entry.lids[from] = to
  entry.phoneLids[to] = from
  const saved = entry.chats && entry.chats[from]
  if (saved) {
    touchChat(entry, to, {
      name: saved.saved_name || '',
      fromPhone: !!saved.saved_name,
      profile: saved.profile_name || '',
      preview: saved.preview,
      at: saved.at,
      unread: saved.unread,
    })
  }
}

function rememberContact(entry, person) {
  if (!person) return
  const saved = String(person.name || '').trim()
  const notify = String(person.notify || person.verifiedName || '').trim()
  const rawId = String(person.id || '').split(':')[0]
  let phone = phoneJid(person.phoneNumber || (rawId.indexOf('@s.whatsapp.net') !== -1 ? rawId : ''))
  if (!phone) {
    const bare = rawId.replace(/\D/g, '')
    if (rawId.indexOf('@') === -1 && bare.length >= 8 && bare.length <= 15) phone = bare + '@s.whatsapp.net'
  }
  const lid = String(person.lid || (String(person.id || '').indexOf('@lid') !== -1 ? person.id : '')).split(':')[0]
  if (!entry.book) entry.book = {}
  const phoneName = saved && !looksLikeNumber(saved) ? saved.slice(0, 80) : ''
  const pushName = notify && !looksLikeNumber(notify) ? notify.slice(0, 80) : ''
  const keep = (key) => {
    if (!key) return
    const current = entry.book[key] || { name: '', saved: false }
    if (phoneName) {
      const chosen = keepSavedName(current.saved ? current.name : '', phoneName, true)
      entry.book[key] = { name: chosen, saved: true }
      return
    }
    if (current.saved && current.name) {
      entry.book[key] = current
      return
    }
    if (pushName) entry.book[key] = { name: pushName, saved: false }
  }
  keep(phone)
  keep(lid)
  if (phone || lid) scheduleSave(entry)
  if (lid && phone) rememberLid(entry, lid, phone)
  if (phone || lid) {
    note(entry, {
      kind: 'contact',
      jid: phone || lid,
      phone: phone ? jidDigits(phone) : '',
      lid: lid ? jidDigits(lid) : '',
      saved_name: phoneName,
      profile_name: pushName,
    })
  }
  const target = phone || (String(person.id || '').indexOf('@g.us') !== -1 ? String(person.id) : '')
  const existing = target && entry.chats && entry.chats[target] ? target : (lid && entry.chats && entry.chats[lid] ? lid : '')
  if (!existing) return
  if (phoneName) touchChat(entry, existing, { name: phoneName, trusted: true, fromPhone: true })
  else if (pushName) touchChat(entry, existing, { profile: pushName })
}

function touchChat(entry, jid, patch) {
  let id = String(jid || '').split(':')[0]
  if (!id || id.indexOf('@broadcast') !== -1) return
  if (id.endsWith('@lid') && entry.lids && entry.lids[id]) id = entry.lids[id]
  if (!entry.chats) entry.chats = {}
  const current = entry.chats[id] || { jid: id, name: '', preview: '', at: 0, unread: 0 }
  const previousSaved = current.saved_name || ''
  const book = entry.book && entry.book[id]
  if (book && book.saved && book.name) {
    current.saved_name = keepSavedName(current.saved_name, book.name, true)
  }
  if (patch.fromPhone && patch.name) {
    current.saved_name = keepSavedName(current.saved_name, patch.name, true)
  }
  if (patch.profile && !looksLikeNumber(patch.profile)) current.profile_name = String(patch.profile).slice(0, 80)
  if (!patch.fromPhone && patch.trusted && patch.name && !looksLikeNumber(patch.name) && !current.profile_name) {
    current.profile_name = String(patch.name).slice(0, 80)
  }
  const saved = current.saved_name || ''
  const profile = current.profile_name || ''
  current.name = saved || profile || current.name || ''
  if (patch.preview) current.preview = String(patch.preview).slice(0, 140)
  const at = when(patch.at)
  if (at && at >= (current.at || 0)) current.at = at
  if (typeof patch.unread === 'number' && !(patch.historical && entry.unreadReset)) {
    current.unread = patch.unread < 0 ? 1 : patch.unread
  }
  if (patch.messaged) current.messaged = true
  if (typeof patch.archived === 'boolean') current.archived = patch.archived
  entry.chats[id] = current
  scheduleSave(entry)
  if (current.saved_name && current.saved_name !== previousSaved) {
    note(entry, {
      kind: 'chat',
      jid: id,
      phone: id.endsWith('@s.whatsapp.net') ? jidDigits(id) : '',
      saved_name: current.saved_name,
    })
  }
}

function chatRows(entry) {
  const merged = {}
  Object.keys(entry.chats || {}).forEach((jid) => {
    const row = entry.chats[jid]
    if (!row || row.archived || !(row.at > 0)) return
    if (!row.messaged && !row.preview && !(row.unread > 0)) return
    let id = String(jid || '')
    const lid = id.endsWith('@lid') ? id : ''
    if (lid && entry.lids && entry.lids[lid]) id = entry.lids[lid]
    id = phoneJid(id) || (id.endsWith('@g.us') ? id : (id.endsWith('@lid') ? id : ''))
    if (!id || id.endsWith('@lid')) {
      if (!lid) return
      id = lid
    }
    const phone = id.endsWith('@s.whatsapp.net') ? jidDigits(id) : ''
    if (phone && (phone.length < 8 || phone.length > 15)) return
    const typing = phone && entry.typing ? entry.typing[phone] : null
    const current = merged[id] || { jid: id, name: '', saved_name: '', profile_name: '', phone, lid: lid ? jidDigits(lid) : '', preview: '', at: 0, unread: 0, typing: '', seen: false }
    const book = entry.book && (entry.book[id] || entry.book[jid])
    const savedName = (book && book.saved && book.name) ? book.name : (row.saved_name || '')
    const profileName = row.profile_name || ''
    current.saved_name = savedName || current.saved_name || ''
    current.profile_name = profileName || current.profile_name || ''
    current.name = current.saved_name || current.profile_name || ''
    if (typing && typing.kind && Date.now() - typing.at < 8000) current.typing = typing.kind
    if (!current.seen || (row.at || 0) >= (current.at || 0)) {
      if ((row.at || 0) >= (current.at || 0)) {
        current.preview = row.preview || current.preview
        current.at = row.at || current.at
      }
      current.unread = typeof row.unread === 'number' ? row.unread : 0
      current.seen = true
    }
    merged[id] = current
  })
  const rows = Object.keys(merged).map((jid) => merged[jid])
  rows.sort((left, right) => (right.at || 0) - (left.at || 0))
  return rows.slice(0, 80)
}

function contactRows(entry) {
  const merged = {}
  const mine = String(entry.phone || '').replace(/\D/g, '')
  const add = (jid, name, saved) => {
    const id = String(jid || '')
    const phone = id.endsWith('@s.whatsapp.net') ? jidDigits(id) : ''
    if (!phone || phone === mine || phone.length < 8 || phone.length > 15) return
    const current = merged[phone] || { jid: phone + '@s.whatsapp.net', name: '', saved_name: '', profile_name: '', phone, saved: false }
    if (name && !looksLikeNumber(name)) {
      if (saved) {
        current.saved_name = name.slice(0, 80)
        current.saved = true
      } else if (!current.saved_name) {
        current.profile_name = preferName(current.profile_name, name)
      }
    }
    current.name = current.saved_name || current.profile_name || ''
    merged[phone] = current
  }
  Object.keys(entry.book || {}).forEach((key) => {
    const row = entry.book[key] || {}
    let id = key
    if (id.endsWith('@lid') && entry.lids && entry.lids[id]) id = entry.lids[id]
    add(id, row.name, !!row.saved)
  })
  Object.keys(entry.chats || {}).forEach((jid) => {
    const row = entry.chats[jid]
    if (!row) return
    let id = jid
    if (id.endsWith('@lid') && entry.lids && entry.lids[id]) id = entry.lids[id]
    if (row.saved_name) add(id, row.saved_name, true)
    if (row.profile_name) add(id, row.profile_name, false)
  })
  return Object.keys(merged).map((phone) => merged[phone])
}

function rememberMessage(entry, msg, live) {
  if (!msg || !msg.key) return
  const text = messageText(msg.message).trim()
  let jid = String(msg.key.remoteJid || '').split(':')[0]
  const alt = String(msg.key.remoteJidAlt || '')
  if (jid.endsWith('@lid') && alt.indexOf('@s.whatsapp.net') !== -1) {
    rememberLid(entry, jid, alt)
  }
  const at = when(msg.messageTimestamp) || (live ? Math.floor(Date.now() / 1000) : 0)
  const stored = jid.endsWith('@lid') && entry.lids && entry.lids[jid] ? entry.lids[jid] : jid
  if (jid === 'status@broadcast') {
    rememberStatus(entry, msg, text, at)
    return
  }
  if (jid && (jid.endsWith('@s.whatsapp.net') || jid.endsWith('@lid') || jid.endsWith('@g.us'))) {
    const prior = entry.chats && (entry.chats[jid] || entry.chats[stored])
    const unread = live && !msg.key.fromMe
      ? ((prior && prior.unread > 0 ? prior.unread : 0) + 1)
      : undefined
    touchChat(entry, jid, {
      profile: !msg.key.fromMe && msg.pushName ? msg.pushName : '',
      preview: text || (msg.message && msg.message.imageMessage ? 'Photo' : (msg.message && msg.message.audioMessage ? 'Voice note' : '')),
      at: at,
      messaged: true,
      unread,
    })
  }
  const kind = mediaKind(unwrapMessage(msg.message))
  if (!text && !kind) return
  if (!entry.inbox) entry.inbox = []
  const quote = quoteText(unwrapMessage(msg.message))
  const participant = msg.key.participant ? String(msg.key.participant).split(':')[0] : ''
  const chat = entry.chats && (entry.chats[jid] || entry.chats[stored])
  const book = participant && entry.book ? (entry.book[participant] || null) : null
  entry.inbox.push({
    id: String(msg.key.id || ''),
    from: stored,
    from_me: !!msg.key.fromMe,
    text: text.slice(0, 1000),
    at: at ? String(at) : '',
    receipt: 0,
    type: kind || 'TEXT',
    quote,
  })
  const write = (file, reason) => {
    const id = String(msg.key.id || '')
    ;(entry.inbox || []).forEach((row) => {
      if (row.id === id) row.file = file || ''
    })
    scheduleSave(entry)
    note(entry, {
      kind: 'message',
      live: !!live,
      id,
      jid: stored,
      remote: jidDigits(stored),
      from_me: !!msg.key.fromMe,
      text: text.slice(0, 1000),
      at: at ? String(at) : '',
      type: kind || 'TEXT',
      quote,
      participant,
      participant_saved: book && book.saved && book.name ? String(book.name).slice(0, 80) : '',
      saved_name: chat && chat.saved_name ? chat.saved_name : '',
      profile_name: !msg.key.fromMe && msg.pushName ? String(msg.pushName).slice(0, 80) : '',
      file,
      file_name: mediaFileName(msg.message),
      unavailable: !!kind && !file,
      reason: reason || '',
    })
  }
  if (entry.inbox.length > 500) entry.inbox.splice(0, entry.inbox.length - 500)
  scheduleSave(entry)
  write('', kind ? 'Still loading this file.' : '')
  if (kind) {
    queueMedia(entry, msg, kind, (file, reason) => {
      note(entry, {
        kind: 'media',
        id: String(msg.key.id || ''),
        file: file || '',
        reason: reason || '',
        live: false,
      })
    })
  }
  if (live && msg.key.id) {
    emit(entry, {
      event_id: String(msg.key.id),
      kind: 'message',
      live: true,
      from_me: !!msg.key.fromMe,
      text: text.slice(0, 1000),
      remote: jidDigits(jid),
      at: String(msg.messageTimestamp || ''),
    })
  }
}

function rememberStatus(entry, msg, text, at) {
  if (!entry.statuses) entry.statuses = []
  const id = String(msg.key && msg.key.id ? msg.key.id : '')
  if (id && entry.statuses.some((row) => row.id === id)) return
  const participant = msg.key && msg.key.participant ? String(msg.key.participant).split(':')[0] : ''
  const fromMe = !!(msg.key && msg.key.fromMe)
  const phone = jidDigits(participant)
  const book = participant && entry.book ? (entry.book[participant] || null) : null
  const name = fromMe
    ? 'My status'
    : ((book && book.name) || (msg.pushName ? String(msg.pushName) : '') || phone || 'Status')
  let caption = String(text || '').replace(/^\[(image|video|voice|document)\]$/i, '').trim()
  if (!caption && msg.message && (msg.message.imageMessage || (unwrapMessage(msg.message) || {}).imageMessage)) caption = 'Photo'
  const cutoff = Math.floor(Date.now() / 1000) - 86400
  entry.statuses = entry.statuses.filter((row) => Number(row.at || 0) >= cutoff)
  entry.statuses.unshift({
    id,
    name: String(name).slice(0, 80),
    text: caption.slice(0, 180),
    at: at ? String(at) : '',
    from_me: fromMe,
    phone,
  })
  if (entry.statuses.length > 40) entry.statuses.length = 40
  scheduleSave(entry)
}

function rememberCall(entry, call) {
  if (!entry || !call) return
  if (!entry.calls) entry.calls = []
  const id = String(call.id || '')
  const from = String(call.from || call.chatId || '').split(':')[0]
  const phone = jidDigits(from)
  const status = String(call.status || 'offer')
  const at = call.date ? Math.floor(new Date(call.date).getTime() / 1000) : Math.floor(Date.now() / 1000)
  const mine = jidDigits(entry.phone || '')
  const book = from && entry.book ? (entry.book[from] || null) : null
  const chat = from && entry.chats ? (entry.chats[from] || null) : null
  const name = (book && book.name) || (chat && (chat.saved_name || chat.name || chat.profile)) || phone || 'Call'
  const existing = id ? entry.calls.find((row) => row.id === id) : null
  if (existing) {
    existing.status = status
    existing.at = String(at || existing.at || '')
    scheduleSave(entry)
    return
  }
  entry.calls.unshift({
    id,
    name: String(name).slice(0, 80),
    phone,
    at: at ? String(at) : '',
    status,
    video: !!call.isVideo,
    from_me: mine !== '' && phone === mine,
  })
  if (entry.calls.length > 80) entry.calls.length = 80
  scheduleSave(entry)
}

function mediaExt(kind, message) {
  if (kind === 'DOCUMENT' && message && message.documentMessage && message.documentMessage.fileName) {
    const ext = String(message.documentMessage.fileName).split('.').pop()
    if (ext && /^[a-z0-9]{1,5}$/i.test(ext)) return ext.toLowerCase()
  }
  if (kind === 'IMAGE') return 'jpg'
  if (kind === 'VIDEO') return 'mp4'
  if (kind === 'AUDIO') return 'ogg'
  if (kind === 'STICKER') return 'webp'
  return 'bin'
}

function queueMedia(entry, msg, kind, done) {
  if (!entry.mediaJobs) entry.mediaJobs = []
  if (!entry.mediaBusy) entry.mediaBusy = 0
  const run = () => {
    while (entry.mediaBusy < 2 && entry.mediaJobs.length) {
      const job = entry.mediaJobs.shift()
      entry.mediaBusy += 1
      saveMedia(entry, job.msg, job.kind)
        .then((saved) => job.done(saved && saved.file ? saved.file : '', saved && saved.reason ? saved.reason : ''))
        .catch(() => job.done('', 'WhatsApp did not send this file to MAI.'))
        .then(() => {
          entry.mediaBusy = Math.max(0, entry.mediaBusy - 1)
          run()
        })
    }
  }
  entry.mediaJobs.push({ msg, kind, done })
  while (entry.mediaJobs.length > 200) {
    const dropped = entry.mediaJobs.pop()
    if (dropped && dropped.done) dropped.done('', 'MAI was still saving other files, so this one was not downloaded.')
  }
  run()
}

function mediaFileName(message) {
  const raw = unwrapMessage(message)
  if (raw && raw.documentMessage && raw.documentMessage.fileName) {
    return String(raw.documentMessage.fileName).slice(0, 180)
  }
  return ''
}

async function saveMedia(entry, msg, kind) {
  if (!entry || !kind || typeof downloadMediaMessage !== 'function') {
    return { file: '', reason: 'This engine cannot download that file.' }
  }
  const name = String(msg.key && msg.key.id ? msg.key.id : Date.now()).replace(/[^A-Za-z0-9_-]/g, '').slice(0, 80) + '.' + mediaExt(kind, unwrapMessage(msg.message))
  const dir = path.join(sessionDir(entry.id), 'media')
  const full = path.join(dir, name)
  if (fs.existsSync(full) && fs.statSync(full).size > 0) {
    return { file: 'sessions/' + entry.id + '/media/' + name, reason: '' }
  }
  let buffer = null
  try {
    buffer = await downloadMediaMessage(msg, 'buffer', {}, {
      logger,
      reuploadRequest: entry.sock && entry.sock.updateMediaMessage ? entry.sock.updateMediaMessage.bind(entry.sock) : undefined,
    })
  } catch (e) {
    return { file: '', reason: 'WhatsApp did not send this file to MAI. It is still on the phone.' }
  }
  if (!buffer || !buffer.length) {
    return { file: '', reason: 'WhatsApp did not send this file to MAI. It is still on the phone.' }
  }
  if (mediaTooLarge(buffer.length)) {
    return { file: '', reason: mediaLimitReason() }
  }
  ensureDir(dir)
  fs.writeFileSync(full, buffer)
  return { file: 'sessions/' + entry.id + '/media/' + name, reason: '' }
}

function mediaKind(message) {
  if (!message) return ''
  if (message.imageMessage) return message.imageMessage.isAnimated ? 'STICKER' : 'IMAGE'
  if (message.stickerMessage) return 'STICKER'
  if (message.videoMessage) return 'VIDEO'
  if (message.audioMessage) return 'AUDIO'
  if (message.documentMessage) return 'DOCUMENT'
  return ''
}

function quoteText(message) {
  const info = message && message.extendedTextMessage && message.extendedTextMessage.contextInfo
  if (!info || !info.quotedMessage) return ''
  return messageText(info.quotedMessage).trim().slice(0, 300)
}

function note(entry, event) {
  if (!entry || !entry.id) return
  entry.seq = (entry.seq || 0) + 1
  const row = Object.assign({ seq: entry.seq, generation: entry.generation || 1 }, event)
  if (row.id) {
    if (!entry.keys) entry.keys = {}
    entry.keys[row.id] = { text: row.text || '', type: row.type || 'TEXT' }
    const ids = Object.keys(entry.keys)
    if (ids.length > 500) delete entry.keys[ids[0]]
  }
  if (!entry.events) entry.events = []
  entry.events.push(row)
  if (entry.events.length > 8000) entry.events.splice(0, entry.events.length - 8000)
  fs.appendFile(path.join(sessionDir(entry.id), 'events.jsonl'), JSON.stringify(row) + '\n', () => {})
  rememberTail(entry)
}

function rememberTail(entry) {
  if (!entry || !entry.id) return
  clearTimeout(entry.tailTimer)
  entry.tailTimer = setTimeout(() => {
    try {
      fs.writeFileSync(path.join(sessionDir(entry.id), 'events.tail.json'), JSON.stringify({
        seq: entry.seq || 0,
        events: (entry.events || []).slice(-400),
      }))
    } catch (e) {}
  }, 400)
  if (entry.tailTimer && typeof entry.tailTimer.unref === 'function') entry.tailTimer.unref()
}

function hydrateTail(entry) {
  if (!entry || !entry.id || (entry.events && entry.events.length)) return
  try {
    const saved = JSON.parse(fs.readFileSync(path.join(sessionDir(entry.id), 'events.tail.json'), 'utf8'))
    const rows = saved && Array.isArray(saved.events) ? saved.events.slice(-400) : []
    const generation = entry.generation || 1
    entry.events = rows.map((row) => Object.assign({}, row, { generation: generation }))
    entry.seq = entry.events.reduce((max, row) => Math.max(max, Number(row.seq) || 0), 0)
  } catch (e) {}
}

function readEvents(entry, after) {
  const events = []
  const list = entry.events || []
  const generation = entry.generation || 1
  for (let i = 0; i < list.length; i++) {
    const row = list[i]
    if (row && row.seq > after && row.generation === generation) {
      events.push(row)
      if (events.length >= 200) break
    }
  }
  return events
}

async function attachLids(entry) {
  if (!entry || !entry.sock || entry.lidScan || typeof entry.sock.onWhatsApp !== 'function') return
  entry.lidScan = true
  const phones = Object.keys(entry.chats || {}).filter((jid) => jid.indexOf('@s.whatsapp.net') !== -1).slice(0, 40)
  if (!phones.length) return
  try {
    const rows = await entry.sock.onWhatsApp.apply(entry.sock, phones)
    const lids = entry.lids || {}
    ;(rows || []).forEach((row) => {
      if (!row || !row.lid || !row.jid) return
      const lid = String(row.lid).indexOf('@') === -1 ? String(row.lid) + '@lid' : String(row.lid)
      lids[lid] = String(row.jid)
    })
    entry.lids = lids
    ;(entry.inbox || []).forEach((msg) => {
      if (lids[msg.from]) msg.from = lids[msg.from]
    })
    scheduleSave(entry)
  } catch (e) {}
}

function pullReadState(entry, sock, dir) {
  if (!sock || typeof sock.resyncAppState !== 'function' || entry.readAsked) return
  entry.readAsked = true
  entry.unreadReset = true
  const mark = path.join(dir, 'read-state.v1')
  Object.keys(entry.chats || {}).forEach((jid) => { entry.chats[jid].unread = 0 })
  scheduleSave(entry)
  let first = true
  try { first = !fs.existsSync(mark) } catch (e) { first = true }
  if (first) {
    try {
      fs.readdirSync(dir).forEach((file) => {
        if (file.indexOf('app-state-sync-version-regular_high') === 0) fs.rmSync(path.join(dir, file), { force: true })
      })
    } catch (e) {}
  }
  sock.resyncAppState(['regular_high'], true)
    .then(() => {
      entry.readReady = true
      try { fs.writeFileSync(mark, String(Date.now())) } catch (e) {}
      note(entry, { kind: 'unread-ready' })
    })
    .catch(() => { entry.readAsked = false })
}

function watchTyping(entry, jid) {
  if (!entry || !entry.sock || typeof entry.sock.presenceSubscribe !== 'function') return
  let id = String(jid || '').split(':')[0]
  if (!id || id.indexOf('@broadcast') !== -1) return
  if (id.endsWith('@lid') && entry.lids && entry.lids[id]) id = entry.lids[id]
  if (!entry.watching) entry.watching = {}
  const now = Date.now()
  if (entry.watching[id] && now - entry.watching[id] < 45000) return
  entry.watching[id] = now
  entry.sock.presenceSubscribe(id).catch(() => {})
}

function watchRecentTyping(entry) {
  chatRows(entry).slice(0, 30).forEach((row) => watchTyping(entry, row.jid))
}

function rememberTyping(entry, chatId, person, kind) {
  const active = kind === 'composing' || kind === 'recording'
  const source = String(chatId || '').endsWith('@g.us') ? person : chatId
  const phone = jidDigits(String(source || '').split(':')[0])
  if (!phone) return
  if (!entry.typing) entry.typing = {}
  entry.typing[phone] = { kind: active ? kind : '', at: Date.now() }
  note(entry, { kind: 'presence', jid: String(chatId || ''), phone, presence: active ? kind : 'paused' })
}

function scheduleInboxSync(entry, sock, dir, id) {
  if (!entry || entry.inboxSyncTimer) return
  entry.inboxSyncTimer = setTimeout(() => {
    entry.inboxSyncTimer = null
    if (!sock || entry.sock !== sock || entry.status !== 'CONNECTED') return
    pullAddressBook(entry, sock, dir)
    pullReadState(entry, sock, dir)
    if ((entry.recoverChats || entry.pendingHistory) && !entry.historyAsked && typeof sock.resyncAppState === 'function') {
      entry.historyAsked = true
      sock.resyncAppState(['critical_block', 'critical_unblock_low', 'regular_high', 'regular_low', 'regular'], true)
        .then(() => {
          console.error('mai chats ' + id + ' ' + Object.keys(entry.chats || {}).length)
        })
        .catch((error) => {
          const message = error && error.message ? String(error.message) : 'sync failed'
          note(entry, { kind: 'history', phase: 'failed' })
          console.error('mai chat sync ' + message.slice(0, 140))
        })
    }
  }, 4000)
  if (typeof entry.inboxSyncTimer.unref === 'function') entry.inboxSyncTimer.unref()
}

function pullAddressBook(entry, sock, dir) {
  if (!sock || typeof sock.resyncAppState !== 'function' || entry.bookAsked) return
  entry.bookAsked = true
  const mark = path.join(dir, 'address-book.v5')
  let first = true
  try { first = !fs.existsSync(mark) } catch (e) { first = true }
  if (first) {
    try {
      fs.readdirSync(dir).forEach((file) => {
        if (file.indexOf('app-state-sync-version-critical_unblock_low') === 0 || file.indexOf('app-state-sync-version-regular') === 0) {
          fs.rmSync(path.join(dir, file), { force: true })
        }
      })
    } catch (e) {}
  }
  sock.resyncAppState(['critical_unblock_low', 'regular_low', 'regular'], first)
    .then(() => {
      try { fs.writeFileSync(mark, String(Date.now())) } catch (e) {}
      note(entry, {
        kind: 'history',
        phase: 'contacts',
        contacts: contactRows(entry).length,
        chats: chatRows(entry).length,
      })
      if (entry.wantToday) {
        entry.wantToday = false
      }
    })
    .catch(() => { entry.bookAsked = false })
}

function keepAddressBookFresh(entry, sock, dir) {
  if (!entry || entry.bookTimer) return
  entry.bookTimer = setInterval(() => {
    if (!entry.sock || entry.status !== 'CONNECTED') return
    entry.bookAsked = false
    try { fs.unlinkSync(path.join(dir, 'address-book.v5')) } catch (e) {}
    pullAddressBook(entry, sock, dir)
  }, 15 * 60 * 1000)
  if (typeof entry.bookTimer.unref === 'function') entry.bookTimer.unref()
}

function sessionDir(id) {
  return path.join(sessionRoot, id)
}

function historyIsComplete(dir) {
  try {
    return historyMarkerComplete(fs.readFileSync(path.join(dir, 'history.ready'), 'utf8'))
  } catch (e) {
    return false
  }
}

function holdHistory(entry, msg) {
  if (!entry || entry.allowHistory || !msg) return
  const note = getHistoryMsg(msg.message)
  if (!note || Number(note.syncType) === 6) return
  const raw = note.mediaKey
  let mediaKey = ''
  if (typeof raw === 'string') mediaKey = raw
  else if (raw) {
    try { mediaKey = Buffer.from(raw).toString('base64') } catch (e) { mediaKey = '' }
  }
  if (!mediaKey || (!note.directPath && !note.url)) return
  const row = {
    directPath: note.directPath ? String(note.directPath) : '',
    url: note.url ? String(note.url) : '',
    mediaKey,
    syncType: Number(note.syncType || 0),
  }
  const key = row.directPath || row.url
  if (!entry.historyQueue) entry.historyQueue = []
  if (entry.historyQueue.some((item) => (item.directPath || item.url) === key)) return
  entry.historyQueue.push(row)
  try {
    fs.writeFileSync(path.join(sessionDir(entry.id), 'history-queue.json'), JSON.stringify(entry.historyQueue))
  } catch (e) {}
  if (entry.awaitToday && !entry.historyDraining && !entry.manualOnly) {
    entry.awaitToday = false
    clearTimeout(entry.todayTimer)
    syncToday(entry).catch(() => note(entry, { kind: 'history', phase: 'failed' }))
  }
}

function applyHistory(entry, payload) {
  const chats = payload && payload.chats ? payload.chats : []
  const contacts = payload && payload.contacts ? payload.contacts : []
  const messages = payload && payload.messages ? payload.messages : []
  chats.forEach((chat) => touchChat(entry, chat.id, {
    name: chat.name || '',
    trusted: !!(chat.name && !looksLikeNumber(chat.name)),
    at: Number(chat.conversationTimestamp) || 0,
    unread: Number(chat.unreadCount) || 0,
    historical: true,
    archived: !!chat.archived,
    messaged: !!(Number(chat.conversationTimestamp) || chat.unreadCount),
  }))
  contacts.forEach((person) => rememberContact(entry, person))
  messages.forEach((msg) => rememberMessage(entry, msg, false))
  const decision = classifyHistory(payload, entry.historyAsk && entry.historyAsk.jid)
  if (decision.page) {
    if (entry.historyAsk) entry.historyAsk.state = decision.state
    note(entry, {
      kind: 'history-page',
      jid: decision.jid,
      state: decision.state,
      count: decision.count,
      request_id: entry.historyAsk && entry.historyAsk.id ? entry.historyAsk.id : '',
    })
    return
  }
  note(entry, historySyncNote(decision, {
    contacts: contactRows(entry).length,
    chats: chatRows(entry).length,
  }))
  if (decision.complete) {
    try { fs.writeFileSync(path.join(sessionDir(entry.id), 'history.ready'), '100') } catch (e) {}
    entry.historyReady = true
  }
}

const LATER_BATCH = 80

function startOfTodaySeconds() {
  const offset = 60 * 60 * 1000
  const local = new Date(Date.now() + offset)
  local.setUTCHours(0, 0, 0, 0)
  return Math.floor((local.getTime() - offset) / 1000)
}

function laterFile(entry) {
  return path.join(sessionDir(entry.id), 'history-later.jsonl')
}

function laterCount(entry) {
  if (typeof entry.laterCount === 'number') return entry.laterCount
  try {
    entry.laterCount = parseInt(fs.readFileSync(path.join(sessionDir(entry.id), 'history-later.count'), 'utf8'), 10) || 0
  } catch (e) {
    entry.laterCount = 0
  }
  return entry.laterCount
}

function setLaterCount(entry, count) {
  entry.laterCount = Math.max(0, count)
  try { fs.writeFileSync(path.join(sessionDir(entry.id), 'history-later.count'), String(entry.laterCount)) } catch (e) {}
}

function olderWaiting(entry) {
  return laterCount(entry) + ((entry.historyQueue && entry.historyQueue.length) || 0)
}

function packMessage(msg) {
  if (!msg || !msg.key) return null
  const text = messageText(msg.message).trim().slice(0, 1000)
  const kind = mediaKind(unwrapMessage(msg.message))
  const id = String(msg.key.id || '')
  const jid = String(msg.key.remoteJid || '').split(':')[0]
  if (!id || !jid) return null
  return {
    id,
    jid,
    from_me: !!msg.key.fromMe,
    at: when(msg.messageTimestamp) || 0,
    text,
    push: msg.pushName ? String(msg.pushName).slice(0, 80) : '',
    type: kind || 'TEXT',
  }
}

function unpackMessage(row) {
  const text = row.text || (row.type && row.type !== 'TEXT' ? row.type : '')
  return {
    key: { remoteJid: row.jid, fromMe: !!row.from_me, id: row.id },
    messageTimestamp: row.at || 0,
    pushName: row.push || '',
    message: { conversation: text },
  }
}

function pause() {
  return new Promise((resolve) => setImmediate(resolve))
}

async function appendLater(entry, messages) {
  let added = 0
  const lines = []
  const flush = () => {
    if (!lines.length) return
    fs.appendFileSync(laterFile(entry), lines.join('\n') + '\n')
    added += lines.length
    lines.length = 0
  }
  for (let i = 0; i < messages.length; i++) {
    const packed = packMessage(messages[i])
    if (!packed) continue
    lines.push(JSON.stringify(packed))
    if (lines.length >= 200) {
      flush()
      await pause()
    }
  }
  flush()
  setLaterCount(entry, laterCount(entry) + added)
}

function saveQueue(entry) {
  try {
    fs.writeFileSync(path.join(sessionDir(entry.id), 'history-queue.json'), JSON.stringify(entry.historyQueue || []))
  } catch (e) {}
}

async function downloadQueued(entry) {
  if (!entry.historyQueue || !entry.historyQueue.length) return null
  const row = entry.historyQueue.shift()
  saveQueue(entry)
  return downloadAndProcessHistorySyncNotification({
    directPath: row.directPath,
    url: row.url || undefined,
    mediaKey: Buffer.from(row.mediaKey, 'base64'),
  }, {})
}

async function keepToday(entry, payload) {
  const chats = payload && payload.chats ? payload.chats : []
  const contacts = payload && payload.contacts ? payload.contacts : []
  const messages = payload && payload.messages ? payload.messages : []
  chats.forEach((chat) => touchChat(entry, chat.id, {
    name: chat.name || '',
    trusted: !!(chat.name && !looksLikeNumber(chat.name)),
    at: Number(chat.conversationTimestamp) || 0,
    unread: Number(chat.unreadCount) || 0,
    historical: true,
    archived: !!chat.archived,
    messaged: !!(Number(chat.conversationTimestamp) || chat.unreadCount),
  }))
  contacts.forEach((person) => rememberContact(entry, person))
  const since = startOfTodaySeconds()
  const older = []
  for (let i = 0; i < messages.length; i++) {
    const msg = messages[i]
    const at = when(msg && msg.messageTimestamp) || 0
    if (!at || at < since) older.push(msg)
    else rememberMessage(entry, msg, false)
    if (i % 20 === 0) await pause()
  }
  await appendLater(entry, older)
}

function todayStamp() {
  const offset = 60 * 60 * 1000
  const local = new Date(Date.now() + offset)
  return stampFromParts(local.getUTCFullYear(), local.getUTCMonth() + 1, local.getUTCDate())
}

function stampFromParts(year, month, day) {
  return year + '-' + (month < 10 ? '0' : '') + month + '-' + (day < 10 ? '0' : '') + day
}

function previousDay(stamp) {
  const parts = String(stamp || '').split('-')
  const prev = new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2])) - 86400000)
  return stampFromParts(prev.getUTCFullYear(), prev.getUTCMonth() + 1, prev.getUTCDate())
}

function messageDay(seconds) {
  const offset = 60 * 60 * 1000
  const local = new Date((Number(seconds) || 0) * 1000 + offset)
  return stampFromParts(local.getUTCFullYear(), local.getUTCMonth() + 1, local.getUTCDate())
}

function dayLabel(stamp) {
  const parts = String(stamp || '').split('-')
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
  const month = months[Number(parts[1]) - 1] || ''
  return Number(parts[2] || 0) + (month ? ' ' + month : '')
}

function dayCursor(entry) {
  if (!entry) return ''
  if (entry.dayCursor) return entry.dayCursor
  try { entry.dayCursor = fs.readFileSync(path.join(sessionDir(entry.id), 'history-day.txt'), 'utf8').trim() } catch (e) { entry.dayCursor = '' }
  return entry.dayCursor
}

function setDayCursor(entry, stamp) {
  entry.dayCursor = stamp
  try { fs.writeFileSync(path.join(sessionDir(entry.id), 'history-day.txt'), stamp) } catch (e) {}
}

function scheduleNextDay(entry) {
  if (!entry || entry.manualOnly || entry.dayTimer) return
  entry.dayTimer = setTimeout(() => {
    entry.dayTimer = null
    takeNextDay(entry).catch(() => note(entry, { kind: 'history', phase: 'failed' }))
  }, 4000)
  if (entry.dayTimer.unref) entry.dayTimer.unref()
}

function finishToday(entry) {
  const older = olderWaiting(entry)
  setDayCursor(entry, todayStamp())
  note(entry, {
    kind: 'history',
    phase: 'today',
    ready: older === 0,
    progress: older === 0 ? 100 : 1,
    contacts: contactRows(entry).length,
    chats: chatRows(entry).length,
    older,
    day: dayLabel(todayStamp()),
  })
}

async function takeNextDay(entry) {
  if (!entry || entry.manualOnly || entry.historyDraining || !dayCursor(entry)) return
  entry.historyDraining = true
  let again = false
  try {
    const target = previousDay(dayCursor(entry))
    if (laterCount(entry) < 1 && entry.historyQueue && entry.historyQueue.length) {
      const data = await downloadQueued(entry)
      await appendLater(entry, data && data.messages ? data.messages : [])
    }
    let raw = ''
    try { raw = fs.readFileSync(laterFile(entry), 'utf8') } catch (e) { raw = '' }
    const lines = raw.split('\n').filter(Boolean)
    const keep = []
    const store = []
    for (let i = 0; i < lines.length; i++) {
      let row = null
      try { row = JSON.parse(lines[i]) } catch (e) { row = null }
      if (!row || messageDay(row.at) !== target) keep.push(lines[i])
      else store.push(row)
      if (i % 40 === 0) await pause()
    }
    try { fs.writeFileSync(laterFile(entry), keep.length ? keep.join('\n') + '\n' : '') } catch (e) {}
    setLaterCount(entry, keep.length)
    for (let i = 0; i < store.length; i++) {
      rememberMessage(entry, unpackMessage(store[i]), false)
      if (i % 20 === 0) await pause()
    }
    setDayCursor(entry, target)
    const left = olderWaiting(entry)
    again = left > 0
    note(entry, {
      kind: 'history',
      phase: 'day',
      ready: left === 0,
      progress: left === 0 ? 100 : 1,
      contacts: contactRows(entry).length,
      chats: chatRows(entry).length,
      older: left,
      day: dayLabel(target),
    })
  } catch (error) {
    const message = error && error.message ? String(error.message) : 'download failed'
    console.error('mai day ' + message.slice(0, 140))
    note(entry, { kind: 'history', phase: 'failed' })
  } finally {
    entry.historyDraining = false
    if (again) scheduleNextDay(entry)
  }
}

async function syncToday(entry) {
  if (!entry || entry.manualOnly || entry.historyDraining) return
  entry.historyDraining = true
  entry.awaitToday = false
  clearTimeout(entry.todayTimer)
  try {
    note(entry, { kind: 'history', phase: 'today' })
    if (entry.historyQueue && entry.historyQueue.length) {
      const data = await downloadQueued(entry)
      if (data) await keepToday(entry, data)
      finishToday(entry)
    } else {
      entry.awaitToday = true
      entry.todayTimer = setTimeout(() => {
        entry.awaitToday = false
        finishToday(entry)
      }, 20000)
      if (entry.todayTimer.unref) entry.todayTimer.unref()
    }
  } catch (error) {
    const message = error && error.message ? String(error.message) : 'download failed'
    console.error('mai today ' + message.slice(0, 140))
    note(entry, { kind: 'history', phase: 'failed' })
  } finally {
    entry.historyDraining = false
    if (entry.awaitToday && entry.historyQueue && entry.historyQueue.length) {
      entry.awaitToday = false
      clearTimeout(entry.todayTimer)
      syncToday(entry).catch(() => note(entry, { kind: 'history', phase: 'failed' }))
    }
  }
}

async function takeLaterBatch(entry) {
  let raw = ''
  try { raw = fs.readFileSync(laterFile(entry), 'utf8') } catch (e) { raw = '' }
  const lines = raw.split('\n').filter(Boolean)
  const batch = lines.slice(0, LATER_BATCH)
  const rest = lines.slice(LATER_BATCH)
  try {
    fs.writeFileSync(laterFile(entry), rest.length ? rest.join('\n') + '\n' : '')
  } catch (e) {}
  setLaterCount(entry, rest.length)
  for (let i = 0; i < batch.length; i++) {
    try { rememberMessage(entry, unpackMessage(JSON.parse(batch[i])), false) } catch (e) {}
    if (i % 20 === 0) await pause()
  }
  return batch.length
}

async function takeOlder(entry) {
  if (!entry || entry.manualOnly || entry.historyDraining) return
  entry.historyDraining = true
  try {
    if (laterCount(entry) < 1 && entry.historyQueue && entry.historyQueue.length) {
      const data = await downloadQueued(entry)
      const messages = data && data.messages ? data.messages : []
      await appendLater(entry, messages)
    }
    await takeLaterBatch(entry)
    const left = olderWaiting(entry)
    note(entry, {
      kind: 'history',
      phase: 'older',
      ready: left === 0,
      progress: left === 0 ? 100 : 1,
      contacts: contactRows(entry).length,
      chats: chatRows(entry).length,
      older: left,
    })
  } catch (error) {
    const message = error && error.message ? String(error.message) : 'download failed'
    console.error('mai older ' + message.slice(0, 140))
    note(entry, { kind: 'history', phase: 'failed' })
  } finally {
    entry.historyDraining = false
  }
}

async function drainHistory(entry) {
  if (!entry || !entry.allowHistory || entry.historyDraining) return
  entry.historyDraining = true
  try {
    while (entry.historyQueue && entry.historyQueue.length) {
      const row = entry.historyQueue.shift()
      try {
        const data = await downloadAndProcessHistorySyncNotification({
          directPath: row.directPath,
          url: row.url || undefined,
          mediaKey: Buffer.from(row.mediaKey, 'base64'),
        }, {})
        applyHistory(entry, data)
      } catch (error) {
        const message = error && error.message ? String(error.message) : 'download failed'
        console.error('mai history ' + message.slice(0, 140))
      }
    }
    try {
      fs.writeFileSync(path.join(sessionDir(entry.id), 'history-queue.json'), JSON.stringify(entry.historyQueue || []))
    } catch (e) {}
  } finally {
    entry.historyDraining = false
    if (entry.allowHistory && entry.historyQueue && entry.historyQueue.length) drainHistory(entry).catch(() => {})
  }
}

let cachedClientVersion = null
let clientVersionCheckedAt = 0
async function clientVersion() {
  const bundled = bundledBaileysVersion(path.dirname(fileURLToPath(import.meta.url)))
  if (!cachedClientVersion) cachedClientVersion = bundled
  if (Date.now() - clientVersionCheckedAt > 6 * 60 * 60 * 1000) {
    clientVersionCheckedAt = Date.now()
    fetchLatestBaileysVersion().then((latest) => {
      cachedClientVersion = chooseClientVersion(latest, bundled)
    }).catch(() => {})
  }
  return cachedClientVersion
}

async function startSocket(id, expected) {
  if (starting.has(id)) {
    const pending = starting.get(id)
    const entry = await pending
    if (expected && entry) entry.expected = expected
    return entry
  }
  const run = startSocketNow(id, expected)
  starting.set(id, run)
  try {
    return await run
  } finally {
    if (starting.get(id) === run) starting.delete(id)
  }
}

async function startSocketNow(id, expected) {
  const existing = sessions.get(id)
  if (expected) {
    if (existing) existing.expected = expected
  }
  // Keep an in-flight QR or reconnect — do not tear it down for parallel open/status calls.
  if (existing && existing.sock && (
    existing.status === 'CONNECTED'
    || existing.status === 'AWAITING_QR'
    || existing.status === 'CONNECTING'
  )) {
    return existing
  }
  if (existing && (existing.status === 'ERROR' || existing.status === 'DISCONNECTED' || existing.status === 'UNLINKED')) {
    existing.retries = 0
    existing.error = null
  }
  if (existing && existing.sock) {
    existing.generation = (existing.generation || 0) + 1
    const previous = existing.sock
    existing.sock = null
    softEnd(previous)
  }
  const dir = sessionDir(id)
  ensureDir(dir)
  if (!claimLock(dir)) {
    throw new Error('This session already has a worker.')
  }
  unsealCreds(dir, process.env.MAI_SESSION_KEY || '')
  const { state, saveCreds } = await useMultiFileAuthState(dir)
  const persistCreds = async () => {
    await saveCreds()
    sealCreds(dir, process.env.MAI_SESSION_KEY || '')
  }
  const entry = existing || { status: 'AWAITING_QR', phone: null, qr: null, sock: null, retries: 0, inbox: [], chats: {} }
  entry.id = id
  loadSavedChats(entry)
  if (entry.justLinked) {
    try { fs.unlinkSync(path.join(dir, 'history.ready')) } catch (e) {}
    try { fs.unlinkSync(path.join(dir, 'address-book.v5')) } catch (e) {}
    try { fs.unlinkSync(path.join(dir, 'history.go')) } catch (e) {}
    try { fs.unlinkSync(path.join(dir, 'history-queue.json')) } catch (e) {}
    try { fs.unlinkSync(path.join(dir, 'history-later.jsonl')) } catch (e) {}
    try { fs.unlinkSync(path.join(dir, 'history-later.count')) } catch (e) {}
    try { fs.unlinkSync(path.join(dir, 'history-day.txt')) } catch (e) {}
    entry.historyQueue = []
    entry.laterCount = 0
    entry.dayCursor = ''
    entry.allowHistory = false
    entry.bookAsked = false
    entry.historyAsked = false
    entry.syncNoted = false
  }
  entry.allowHistory = false
  entry.manualOnly = true
  clearTimeout(entry.dayTimer)
  clearTimeout(entry.todayTimer)
  entry.dayTimer = null
  entry.todayTimer = null
  entry.awaitToday = false
  if (!entry.historyQueue) {
    try { entry.historyQueue = JSON.parse(fs.readFileSync(path.join(dir, 'history-queue.json'), 'utf8')) } catch (e) { entry.historyQueue = [] }
  }
  entry.historyReady = historyIsComplete(dir)
  entry.events = []
  entry.generation = (entry.generation || 0) + 1
  const savedChats = Object.keys(entry.chats || {}).length
  const registered = !!(state.creds && state.creds.registered)
  if (registered) hydrateTail(entry)
  const historyOpen = !historyIsComplete(dir)
  entry.recoverChats = savedChats === 0 || (registered && historyOpen)
  entry.pendingHistory = (shouldSyncFullHistory(entry.registered, historyIsComplete(dir)) && !entry.scanned) || !!entry.justLinked
  const version = await clientVersion()
  if (!entry.chats) entry.chats = {}
  if (expected) entry.expected = expected
  let keptQr = entry.qr || null
  entry.registered = registered
  entry.status = entry.status === 'CONNECTED' ? 'CONNECTED' : (entry.registered && !keptQr ? 'CONNECTING' : 'AWAITING_QR')
  if (entry.scanned && entry.status !== 'CONNECTED') {
    entry.status = 'CONNECTING'
    keptQr = null
  }
  entry.error = null
  entry.qr = keptQr
  entry.pairing = null
  sessions.set(id, entry)
  const sock = makeWASocket({
    version,
    auth: state,
    logger,
    printQRInTerminal: false,
    browser: Browsers.ubuntu('Chrome'),
    qrTimeout: 60000,
    syncFullHistory: false,
    shouldSyncHistoryMessage: (msg) => !!entry.historyAsk && Number(msg && msg.syncType) === 6,
    markOnlineOnConnect: false,
    getMessage: async (key) => {
      const id = key && key.id ? String(key.id) : ''
      let found = id && entry.keys ? entry.keys[id] : null
      if (!found || !found.text) {
        found = findStoredMessage(sessionDir(entry.id), id)
        if (found) {
          if (!entry.keys) entry.keys = {}
          entry.keys[id] = found
        }
      }
      if (!found || !found.text) return undefined
      return { conversation: found.text }
    },
  })
  entry.sock = sock
  const generation = entry.generation
  const current = () => entry.generation === generation
  if (sock.ws && typeof sock.ws.on === 'function') {
    sock.ws.on('error', () => {})
  }
  sock.ev.on('creds.update', persistCreds)
  sock.ev.on('messages.upsert', (packet) => {
    if (!current()) return
    const list = packet && packet.messages ? packet.messages : []
    const live = !packet || packet.type === 'notify'
    list.forEach((msg) => {
      holdHistory(entry, msg)
      rememberMessage(entry, msg, live)
    })
  })
  sock.ev.on('messages.update', (updates) => {
    if (!current()) return
    ;(updates || []).forEach((update) => {
      const id = update && update.key ? String(update.key.id || '') : ''
      const status = update && update.update ? Number(update.update.status) : 0
      if (!id || !status) return
      ;(entry.inbox || []).forEach((row) => {
        if (row.id === id && status > (row.receipt || 0)) row.receipt = status
      })
      scheduleSave(entry)
      note(entry, { kind: 'receipt', id, receipt: status, jid: update.key.remoteJid ? String(update.key.remoteJid).split(':')[0] : '' })
    })
  })
  sock.ev.on('messaging-history.set', (payload) => {
    if (!current()) return
    applyHistory(entry, payload)
  })
  sock.ev.on('chats.upsert', (chats) => {
    if (!current()) return
    ;(chats || []).forEach((chat) => touchChat(entry, chat.id, {
      name: chat.name || '',
      trusted: !!(chat.name && !looksLikeNumber(chat.name)),
      at: Number(chat.conversationTimestamp) || 0,
      unread: Number(chat.unreadCount) || 0,
      historical: true,
      archived: !!chat.archived,
      messaged: !!(Number(chat.conversationTimestamp) || chat.unreadCount),
    }))
  })
  sock.ev.on('chats.update', (chats) => {
    if (!current()) return
    ;(chats || []).forEach((chat) => {
      if (!chat || !chat.id) return
      touchChat(entry, chat.id, {
        name: chat.name || '',
        trusted: !!(chat.name && !looksLikeNumber(chat.name)),
        at: Number(chat.conversationTimestamp) || 0,
        unread: typeof chat.unreadCount === 'number' ? chat.unreadCount : undefined,
        liveRead: true,
        archived: typeof chat.archived === 'boolean' ? chat.archived : undefined,
      })
    })
  })
  sock.ev.on('contacts.upsert', (people) => {
    if (!current()) return
    ;(people || []).forEach((person) => rememberContact(entry, person))
  })
  sock.ev.on('contacts.update', (people) => {
    if (!current()) return
    ;(people || []).forEach((person) => rememberContact(entry, person))
  })
  sock.ev.on('call', (calls) => {
    if (!current()) return
    ;(calls || []).forEach((call) => rememberCall(entry, call))
  })
  sock.ev.on('presence.update', (update) => {
    if (!current()) return
    const chatId = String((update && update.id) || '').split(':')[0]
    const people = update && update.presences ? update.presences : {}
    const ids = Object.keys(people)
    if (!ids.length) {
      rememberTyping(entry, chatId, chatId, 'paused')
      return
    }
    ids.forEach((person) => {
      const row = people[person] || {}
      rememberTyping(entry, chatId, person, String(row.lastKnownPresence || 'paused'))
    })
  })
  sock.ev.on('connection.update', async (update) => {
    if (!current()) return
    if (update.isNewLogin) {
      entry.justLinked = true
      entry.status = 'CONNECTING'
      entry.qr = null
      entry.error = null
    }
    if (update.qr && !entry.scanned && !entry.justLinked) {
      entry.pairReady = true
      if (entry.wantPair) return
      const held = entry.qr && entry.qrAt && (Date.now() - entry.qrAt) < 60000 && !entry.replaceQr
      if (!held) {
        const image = await QRCode.toDataURL(update.qr)
        if (!current()) return
        entry.qr = image
        entry.qrAt = Date.now()
        entry.replaceQr = false
        entry.status = 'AWAITING_QR'
        entry.error = null
      }
    }
    if (update.connection === 'open') {
      entry.scanned = true
      entry.justLinked = false
      entry.status = 'CONNECTED'
      if (entry.wantPair || entry.pairing) console.error('mai pair connected ' + (Date.now() - (entry.pairStarted || Date.now())) + 'ms')
      entry.qr = null
      entry.pairing = null
      entry.retries = 0
      const raw = sock.user && sock.user.id ? String(sock.user.id) : ''
      entry.phone = raw.split(':')[0].split('@')[0]
      const alias = phoneKey(entry.phone)
      if (alias && alias !== id) {
        sessions.set(alias, entry)
      }
      if (!historyIsComplete(dir) && !entry.syncNoted) {
        entry.syncNoted = true
        note(entry, {
          kind: 'history',
          phase: 'contacts',
          ready: true,
          progress: 100,
          contacts: contactRows(entry).length,
          chats: chatRows(entry).length,
          older: olderWaiting(entry),
        })
      }
      keepAddressBookFresh(entry, sock, dir)
      watchRecentTyping(entry)
      if (!entry.lidScan) attachLids(entry).catch(() => {})
      emit(entry, { event_id: 'open-' + Date.now(), kind: 'status', status: 'CONNECTED', phone: entry.phone || '' })
      if (entry.expected && !samePhone(entry.expected, entry.phone)) {
        entry.status = 'ERROR'
        entry.error = 'This WhatsApp is a different number.'
        entry.closing = true
        sock.logout().catch(() => {})
      }
    }
    if (update.connection === 'close') {
      const code = update.lastDisconnect && update.lastDisconnect.error && update.lastDisconnect.error.output
        ? update.lastDisconnect.error.output.statusCode
        : 0
      entry.sock = null
      console.error('mai link closed ' + code)
      if (code === DisconnectReason.loggedOut && entry.wantPair && !entry.registered && !entry.scanned && !entry.justLinked) {
        entry.pairing = null
        entry.pairAsked = false
        entry.pairReady = false
        entry.qr = null
        entry.retries = (entry.retries || 0) + 1
        unlinkKeepHistory(dir)
        if (entry.retries > 2) {
          entry.status = 'ERROR'
          entry.error = 'WhatsApp rejected the link. Create a new code.'
          return
        }
        entry.status = 'CONNECTING'
        setTimeout(() => {
          startSocket(id, entry.expected).catch(() => {
            entry.status = 'ERROR'
            entry.error = 'The link code could not be created. Create a new code.'
          })
        }, 400)
        return
      }
      if (entry.closing || code === DisconnectReason.loggedOut) {
        entry.status = code === DisconnectReason.loggedOut ? 'UNLINKED' : 'DISCONNECTED'
        entry.qr = null
        entry.pairing = null
        unlinkKeepHistory(dir)
        emit(entry, { event_id: 'unlink-' + Date.now(), kind: 'status', status: 'UNLINKED' })
        return
      }
      const restart = code === DisconnectReason.restartRequired || code === 515
      if (entry.justLinked || entry.scanned || entry.registered) {
        entry.status = 'CONNECTING'
        entry.qr = null
        entry.retries = 0
        setTimeout(() => {
          startSocket(id).catch(() => {
            entry.status = 'ERROR'
            entry.error = 'WhatsApp linked, but this computer could not open it. Refresh this page.'
          })
        }, 0)
        return
      }
      const held = entry.qr && entry.qrAt && (Date.now() - entry.qrAt) < 60000
      if (held) {
        entry.status = 'AWAITING_QR'
        return
      }
      if (!restart) entry.retries += 1
      if (entry.retries > 8) {
        entry.status = 'ERROR'
        entry.error = entry.qr ? '' : 'The QR code could not be created. Refresh this page.'
        return
      }
      entry.status = entry.qr ? 'AWAITING_QR' : 'AWAITING_QR'
      entry.replaceQr = true
      setTimeout(() => {
        startSocket(id).catch(() => {
          entry.status = 'ERROR'
          entry.error = 'The QR code could not be created. Refresh this page.'
        })
      }, restart ? 250 : backoffMs(entry.retries))
    }
  })
  return entry
}

function waitForReady(entry, ms) {
  if (!entry || entry.pairReady || entry.pairing || entry.status === 'CONNECTED' || entry.status === 'ERROR') {
    return Promise.resolve()
  }
  return new Promise((resolve) => {
    const started = Date.now()
    const timer = setInterval(() => {
      if (entry.pairReady || entry.pairing || entry.status === 'CONNECTED' || entry.status === 'ERROR' || Date.now() - started >= ms) {
        clearInterval(timer)
        resolve()
      }
    }, 100)
  })
}

function waitForPair(entry, ms) {
  if (!entry || entry.pairing || entry.status === 'CONNECTED' || entry.status === 'ERROR') {
    return Promise.resolve()
  }
  return new Promise((resolve) => {
    const started = Date.now()
    const timer = setInterval(() => {
      if (entry.pairing || entry.status === 'CONNECTED' || entry.status === 'ERROR' || Date.now() - started >= ms) {
        clearInterval(timer)
        resolve()
      }
    }, 100)
  })
}

function waitForQr(entry, ms) {
  if (!entry || entry.qr || entry.status === 'CONNECTED') {
    return Promise.resolve()
  }
  return new Promise((resolve) => {
    const started = Date.now()
    const timer = setInterval(() => {
      if (entry.qr || entry.status === 'CONNECTED' || entry.status === 'ERROR' || Date.now() - started >= ms) {
        clearInterval(timer)
        resolve()
      }
    }, 200)
  })
}

async function forceQr(id) {
  const expected = id.indexOf('p') === 0 ? id.slice(1) : ''
  const existing = sessions.get(id)
  if (existing) existing.wantPair = ''
  if (existing && (existing.status === 'CONNECTED' || existing.status === 'CONNECTING' || existing.scanned || existing.justLinked)) {
    return publicState(existing, true)
  }
  if (existing && existing.qr && existing.qrAt && (Date.now() - existing.qrAt) < 60000) {
    return publicState(existing, true)
  }
  if (existing && existing.sock && existing.status === 'AWAITING_QR' && !existing.qr) {
    await waitForQr(existing, 10000)
    if (existing.qr) return publicState(existing, true)
  }
  if (existing) existing.replaceQr = true
  if (existing && existing.sock) {
    existing.generation = (existing.generation || 0) + 1
    const previous = existing.sock
    existing.sock = null
    softEnd(previous)
  }
  const dir = sessionDir(id)
  unlinkKeepHistory(dir)
  if (existing) {
    existing.qr = null
    existing.pairing = null
    existing.registered = false
    existing.status = 'DISCONNECTED'
    existing.error = null
    existing.retries = 0
    existing.readAsked = false
    existing.bookAsked = false
  }
  const entry = await startSocket(id, expected)
  if (!entry.qr && entry.status !== 'CONNECTED') {
    await waitForQr(entry, 12000)
  }
  entry.qrAt = entry.qr ? Date.now() : 0
  return publicState(entry, true)
}

function retirePairing(entry) {
  if (!entry || entry.status === 'CONNECTED') return
  entry.pairGeneration = (entry.pairGeneration || 0) + 1
  entry.pairing = null
  entry.pairingAt = 0
  entry.pairReady = false
  entry.qr = null
  entry.status = 'DISCONNECTED'
  entry.closing = false
  if (entry.sock) {
    const previous = entry.sock
    entry.sock = null
    entry.generation = (entry.generation || 0) + 1
    softEnd(previous)
  }
}

async function pairingFor(id, phone, fresh) {
  const pairStarted = Date.now()
  let given = String(phone || '').replace(/\D/g, '')
  const prior = sessions.get(id)
  if (given.length < 8 && prior && prior.expected) given = String(prior.expected).replace(/\D/g, '')
  if (given.length < 8 && id.indexOf('p') === 0) given = id.slice(1)
  if (isProtectedPhone(given)) {
    return { status: 'ERROR', phone: null, qr: null, pairing_code: null, pairing_age_ms: 0, error: 'Use your personal WhatsApp number. The business line stays separate.' }
  }
  if (given.length < 8) {
    return { status: 'ERROR', phone: null, qr: null, pairing_code: null, pairing_age_ms: 0, error: 'Enter the WhatsApp number for the link code.' }
  }
  const expired = prior && prior.pairingAt && (Date.now() - prior.pairingAt) >= PAIR_LIFE
  const other = prior && prior.expected && !samePhone(prior.expected, given)
  if (prior && (fresh || expired || other)) retirePairing(prior)
  if (prior) prior.wantPair = given
  const entry = await startSocket(id, given)
  entry.expected = given
  entry.wantPair = given
  entry.pairStarted = pairStarted
  if (entry.status === 'CONNECTED') {
    if (entry.phone && !samePhone(given, entry.phone)) {
      entry.status = 'ERROR'
      entry.error = 'This WhatsApp is a different number.'
      entry.pairing = null
    }
    return publicState(entry, false)
  }
  const still = entry.pairing && entry.pairingAt && (Date.now() - entry.pairingAt) < PAIR_LIFE && samePhone(entry.expected, given)
  if (!fresh && !expired && still) return publicState(entry, false)
  if (!entry.sock || typeof entry.sock.requestPairingCode !== 'function') {
    entry.error = 'The link code is not available on this engine.'
    return publicState(entry, false)
  }
  schedulePairCode(entry, given)
  await waitForPair(entry, 1200)
  return publicState(entry, false)
}

function schedulePairCode(entry, phone) {
  if (!entry || entry.pairTask) return
  const generation = entry.pairGeneration || 0
  entry.error = null
  entry.pairTask = (async () => {
    await waitForReady(entry, 20000)
    if (generation !== (entry.pairGeneration || 0) || entry.pairing || entry.status === 'CONNECTED') return
    if (!entry.sock || !entry.pairReady || entry.wantPair !== phone || typeof entry.sock.requestPairingCode !== 'function') {
      entry.error = 'WhatsApp did not open the link. Create a new code.'
      return
    }
    entry.pairAsked = true
    try {
      const code = await entry.sock.requestPairingCode(phone)
      if (generation !== (entry.pairGeneration || 0)) return
      entry.pairing = String(code || '').replace(/[^A-Za-z0-9-]/g, '').slice(0, 17)
      entry.pairingAt = Date.now()
      entry.qr = null
      entry.retries = 0
      entry.error = entry.pairing ? null : 'The link code could not be created.'
      console.error('mai pair ' + (entry.pairing ? 'displayed' : 'empty') + ' ' + (Date.now() - (entry.pairStarted || Date.now())) + 'ms')
    } catch (error) {
      if (generation !== (entry.pairGeneration || 0)) return
      entry.pairAsked = false
      entry.pairing = null
      entry.error = 'The link code could not be created. Create a new code.'
      console.error('mai pair failed ' + (Date.now() - (entry.pairStarted || Date.now())) + 'ms')
    }
  })().finally(() => {
    if (entry.pairTask) entry.pairTask = null
  })
}

function lidForPhone(entry, phone) {
  if (entry && entry.phoneLids && entry.phoneLids[phone]) return entry.phoneLids[phone]
  const lids = entry && entry.lids ? entry.lids : {}
  const keys = Object.keys(lids)
  for (let i = 0; i < keys.length; i++) {
    if (lids[keys[i]] === phone) return keys[i]
  }
  return ''
}

function cacheLidRows(entry, phone, rows) {
  const row = rows && rows[0]
  if (!row || !row.lid) return ''
  const lid = String(row.lid).indexOf('@') === -1 ? String(row.lid) + '@lid' : String(row.lid).split(':')[0]
  rememberLid(entry, lid, row.jid || phone)
  return lid
}

async function resolveSendJid(entry, to) {
  const raw = String(to || '').trim()
  if (raw.endsWith('@g.us')) return raw
  if (raw.endsWith('@lid')) return raw.split(':')[0]
  const digits = raw.replace(/\D/g, '')
  if (!/^[1-9][0-9]{7,15}$/.test(digits)) return ''
  const lidKey = digits + '@lid'
  if (entry.chats && entry.chats[lidKey]) return lidKey
  if (entry.lids && entry.lids[lidKey]) return lidKey
  const phone = digits + '@s.whatsapp.net'
  const known = lidForPhone(entry, phone)
  if (known) return known
  if (entry.sock && typeof entry.sock.onWhatsApp === 'function') {
    const lookup = entry.sock.onWhatsApp(phone).catch(() => null)
    const raced = await Promise.race([
      lookup,
      new Promise((resolve) => setTimeout(() => resolve('slow'), 350)),
    ])
    lookup.then((rows) => cacheLidRows(entry, phone, rows)).catch(() => {})
    if (raced && raced !== 'slow') {
      const lid = cacheLidRows(entry, phone, raced)
      if (lid) return lid
      const row = raced[0]
      if (row && row.exists === false && digits.length >= 14) return lidKey
    }
  }
  if (digits.length >= 14 && !(entry.chats && entry.chats[phone])) return lidKey
  return phone
}

async function markRead(id, to) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || entry.status !== 'CONNECTED') {
    return { success: false }
  }
  const jid = await resolveSendJid(entry, to)
  if (!jid) return { success: false }
  const keys = []
  ;(entry.inbox || []).forEach((row) => {
    if (!row || row.from_me || !row.id) return
    if (row.from !== jid && row.from !== to) return
    keys.push({ remoteJid: jid, id: String(row.id), fromMe: false })
  })
  Object.keys(entry.chats || {}).forEach((chatId) => {
    if (chatId === jid || (entry.lids && entry.lids[chatId] === jid)) {
      entry.chats[chatId].unread = 0
    }
  })
  scheduleSave(entry)
  if (keys.length && typeof entry.sock.readMessages === 'function') {
    await entry.sock.readMessages(keys.slice(-20))
  }
  return { success: true }
}

async function changeMessage(id, to, key, patch) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || entry.status !== 'CONNECTED' || !key) {
    return { success: false, unsupported: true, error: 'That action is not available on this link yet.' }
  }
  const jid = await resolveSendJid(entry, to)
  if (!jid) return { success: false, error: 'That chat is not available.' }
  const messageKey = { remoteJid: jid, fromMe: true, id: String(key) }
  if (patch.delete) await entry.sock.sendMessage(jid, { delete: messageKey })
  else await entry.sock.sendMessage(jid, { text: String(patch.text || '').slice(0, 1000), edit: messageKey })
  return { success: true }
}

async function showPresence(id, to, state) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || typeof entry.sock.sendPresenceUpdate !== 'function') {
    return { success: false, unsupported: true }
  }
  const jid = await resolveSendJid(entry, to)
  if (!jid) return { success: false }
  watchTyping(entry, jid)
  await entry.sock.sendPresenceUpdate(state === 'recording' ? 'recording' : 'composing', jid)
  return { success: true }
}

async function sendStatus(id, payload) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || entry.status !== 'CONNECTED') {
    return { success: false, error: 'WhatsApp is not linked for this phone yet.' }
  }
  const list = []
  Object.keys(entry.chats || {}).forEach((jid) => {
    if (/@s\.whatsapp\.net$/.test(jid) && list.length < 200) list.push(jid)
  })
  const options = { backgroundColor: '#111b21', statusJidList: list }
  let content
  if (payload.data) {
    const data = Buffer.from(String(payload.data || ''), 'base64')
    if (!data.length || mediaTooLarge(data.length)) {
      return { success: false, error: 'Send a photo up to ' + Math.max(1, Math.round(mediaMaxBytes() / (1024 * 1024))) + ' MB.' }
    }
    content = { image: data, caption: String(payload.caption || payload.text || '').slice(0, 1000) }
  } else {
    const text = String(payload.text || '').trim()
    if (!text) return { success: false, error: 'Write a status.' }
    content = { text }
  }
  const sent = await entry.sock.sendMessage('status@broadcast', content, options)
  const messageId = sent && sent.key ? sent.key.id : null
  return { success: true, id: messageId, msg_id: messageId }
}

async function sendText(id, to, text, quote) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || entry.status !== 'CONNECTED') {
    return { success: false, error: 'WhatsApp is not linked for this phone yet.' }
  }
  const clean = String(text || '').trim()
  if (!clean || clean.length > 1000) {
    return { success: false, error: 'Write a message.' }
  }
  const jid = await resolveSendJid(entry, to)
  if (!jid) return { success: false, error: 'That chat is not available.' }
  const options = {}
  if (quote && quote.id) {
    options.quoted = {
      key: { remoteJid: jid, fromMe: !!quote.from_me, id: String(quote.id) },
      message: { conversation: String(quote.text || '').slice(0, 300) },
    }
  }
  const sent = await entry.sock.sendMessage(jid, { text: clean }, options)
  return { success: true, id: sent && sent.key ? sent.key.id : null }
}

function chatJid(to) {
  let jid = String(to || '').trim()
  if (jid.indexOf('@') === -1) {
    const digits = jid.replace(/\D/g, '')
    if (!/^[1-9][0-9]{7,14}$/.test(digits)) return ''
    return digits + '@s.whatsapp.net'
  }
  if (!/^([1-9][0-9]{7,14}@s\.whatsapp\.net|[0-9]+(-[0-9]+)?@g\.us)$/.test(jid)) return ''
  return jid
}

async function sendFile(id, to, payload) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || entry.status !== 'CONNECTED') {
    return { success: false, error: 'WhatsApp is not linked for this phone yet.' }
  }
  const jid = await resolveSendJid(entry, to)
  if (!jid) return { success: false, error: 'That chat is not available.' }
  const data = Buffer.from(String(payload.data || ''), 'base64')
  if (!data.length || mediaTooLarge(data.length)) {
    return { success: false, error: 'Send a file up to ' + Math.max(1, Math.round(mediaMaxBytes() / (1024 * 1024))) + ' MB.' }
  }
  const caption = String(payload.caption || '').slice(0, 1000)
  const kind = String(payload.kind || 'document')
  let content
  if (kind === 'image') content = { image: data, caption }
  else if (kind === 'video') content = { video: data, caption, mimetype: payload.mime || 'video/mp4' }
  else if (kind === 'sticker') content = { sticker: data }
  else if (kind === 'audio') content = { audio: data, mimetype: payload.mime || 'audio/ogg; codecs=opus', ptt: payload.ptt !== false }
  else content = { document: data, mimetype: payload.mime || 'application/octet-stream', fileName: String(payload.name || 'file').slice(0, 120), caption }
  const sent = await entry.sock.sendMessage(jid, content)
  const messageId = sent && sent.key ? sent.key.id : null
  return { success: true, id: messageId, msg_id: messageId }
}

function readBody(req, limit, done) {
  let raw = ''
  req.on('data', (chunk) => {
    raw += chunk
    if (raw.length > limit) req.destroy()
  })
  req.on('end', () => {
    try {
      done(JSON.parse(raw || '{}'))
    } catch (e) {
      done(null)
    }
  })
}

async function groupsFor(id) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || entry.status !== 'CONNECTED') {
    return { success: false, error: 'WhatsApp is not connected for this company.', groups: [] }
  }
  const listed = await entry.sock.groupFetchAllParticipating()
  const groups = Object.keys(listed || {}).slice(0, 500).map((jid) => {
    const group = listed[jid] || {}
    return {
      jid,
      name: group.subject || '',
      members: Array.isArray(group.participants) ? group.participants.length : 0,
    }
  }).filter((group) => group.name !== '')
  return { success: true, groups }
}

async function groupFor(id, jid) {
  const entry = sessions.get(id)
  if (!entry || !entry.sock || entry.status !== 'CONNECTED') {
    return { success: false, error: 'WhatsApp is not connected for this company.', name: '', participants: [] }
  }
  if (!jid || !jid.endsWith('@g.us')) {
    return { success: false, error: 'Choose a WhatsApp group.', name: '', participants: [] }
  }
  const meta = await entry.sock.groupMetadata(jid)
  const participants = (meta.participants || []).map((person) => {
    const raw = String(person.id || '').split(':')[0]
    const mapped = raw.endsWith('@lid') && entry.lids && entry.lids[raw] ? entry.lids[raw] : raw
    const book = entry.book && (entry.book[mapped] || entry.book[raw])
    const saved = book && book.saved && book.name ? book.name : ''
    const jid = mapped.indexOf('@') === -1 ? mapped + '@s.whatsapp.net' : mapped
    return {
      phone: mapped.split('@')[0],
      jid,
      name: saved,
      saved_name: saved,
      role: person.admin ? 'admin' : 'member',
    }
  })
  return {
    success: true,
    name: meta.subject || '',
    members: participants.length,
    participants,
  }
}

function send(res, status, payload) {
  const body = JSON.stringify(payload)
  res.writeHead(status, {
    'Content-Type': 'application/json',
    'Cache-Control': 'no-store, private',
    'Content-Length': Buffer.byteLength(body),
  })
  res.end(body)
}

function authorized(req) {
  const token = readToken()
  const header = String(req.headers.authorization || '')
  return token !== '' && header === 'Bearer ' + token
}

const server = http.createServer((req, res) => {
  if (!authorized(req)) {
    send(res, 401, { error: 'unauthorized' })
    return
  }
  const url = new URL(req.url, 'http://127.0.0.1')
  const parts = url.pathname.split('/').filter(Boolean)
  if (req.method === 'GET' && url.pathname === '/health') {
    send(res, 200, { ok: true })
    return
  }
  if (req.method === 'POST' && url.pathname === '/sessions') {
    let raw = ''
    req.on('data', (chunk) => {
      raw += chunk
      if (raw.length > 800) {
        req.destroy()
      }
    })
    req.on('end', () => {
      let body = {}
      try {
        body = JSON.parse(raw || '{}')
      } catch (e) {
        send(res, 422, { error: 'invalid' })
        return
      }
      if (isProtectedPhone(body.phone)) {
        send(res, 403, { error: 'protected' })
        return
      }
      const id = opaqueId(body.session_id) || (body.phone ? phoneKey(body.phone) : tenantId(body.tenant_id))
      if (!id) {
        send(res, 422, { error: 'invalid' })
        return
      }
      const expected = body.phone ? String(body.phone).replace(/\D/g, '') : (id.indexOf('p') === 0 ? id.slice(1) : '')
      startSocket(id, expected).then((entry) => {
        const ready = entry.qr || entry.status === 'CONNECTED' ? Promise.resolve() : waitForQr(entry, 1500)
        ready.then(() => send(res, 200, publicState(entry, true)))
      }).catch((error) => {
        const message = error && error.message ? String(error.message).slice(0, 180) : 'WhatsApp could not be started.'
        console.error('session start failed', message)
        send(res, 500, { status: 'ERROR', phone: null, qr: null, pairing_code: null, error: message })
      })
    })
    return
  }
  if (parts[0] === 'sessions' && parts[1]) {
    const id = sessionKey(parts[1])
    if (!id) {
      send(res, 422, { error: 'invalid' })
      return
    }
    if (req.method === 'POST' && parts[2] === 'qr') {
      forceQr(id).then((payload) => send(res, 200, payload)).catch((error) => {
        const message = error && error.message ? String(error.message).slice(0, 180) : 'The QR code could not be created.'
        console.error('qr refresh failed', message)
        send(res, 200, { status: 'ERROR', phone: null, qr: null, qr_age_ms: 0, pairing_code: null, error: message })
      })
      return
    }
    if (req.method === 'POST' && parts[2] === 'pair') {
      readBody(req, 2000, (body) => {
        const linkPhone = body && body.phone ? body.phone : ''
        const fresh = !!(body && (body.fresh === 1 || body.fresh === true || body.fresh === '1'))
        pairingFor(id, linkPhone, fresh).then((payload) => send(res, 200, payload)).catch((error) => {
          const message = error && error.message ? String(error.message).slice(0, 180) : 'The link code could not be created.'
          console.error('pairing code failed', message)
          send(res, 200, { status: 'ERROR', phone: null, qr: null, pairing_code: null, error: message })
        })
      })
      return
    }
    if (req.method === 'GET' && parts[2] === 'statuses') {
      const entry = sessions.get(id) || {}
      send(res, 200, { success: true, statuses: (entry.statuses || []).slice(0, 40) })
      return
    }
    if (req.method === 'GET' && parts[2] === 'calls') {
      const entry = sessions.get(id) || {}
      send(res, 200, { success: true, calls: (entry.calls || []).slice(0, 80) })
      return
    }
    if (req.method === 'GET' && parts[2] === 'chats') {
      const entry = sessions.get(id) || { chats: {} }
      watchRecentTyping(entry)
      send(res, 200, { phone: entry.phone || null, read_ready: !!entry.readReady || !!entry.unreadReset, chats: chatRows(entry) })
      return
    }
    if (req.method === 'GET' && parts[2] === 'contacts') {
      const entry = sessions.get(id) || { book: {}, chats: {} }
      send(res, 200, { phone: entry.phone || null, contacts: contactRows(entry) })
      return
    }
    if (req.method === 'GET' && parts[2] === 'events') {
      const entry = sessions.get(id)
      if (!entry) {
        send(res, 200, { generation: 0, history_ready: false, events: [] })
        return
      }
      const after = Number(url.searchParams.get('after') || 0)
      send(res, 200, {
        generation: entry.generation || 1,
        history_ready: !!entry.historyReady,
        events: readEvents(entry, after),
      })
      return
    }
    if (req.method === 'POST' && parts[2] === 'sync') {
      const entry = sessions.get(id)
      if (!entry || entry.status !== 'CONNECTED' || !entry.sock || isProtectedPhone(entry.phone) || typeof entry.sock.resyncAppState !== 'function') {
        send(res, 200, { ok: false })
        return
      }
      entry.allowHistory = false
      entry.bookAsked = false
      try { fs.unlinkSync(path.join(sessionDir(id), 'address-book.v5')) } catch (e) {}
      entry.wantToday = true
      note(entry, { kind: 'history', phase: 'started' })
      pullAddressBook(entry, entry.sock, sessionDir(id))
      send(res, 200, { ok: true, scope: 'contacts' })
      return
    }
    if (req.method === 'POST' && parts[2] === 'older') {
      const entry = sessions.get(id)
      if (!entry || entry.status !== 'CONNECTED' || !entry.sock || isProtectedPhone(entry.phone)) {
        send(res, 200, { ok: false, older: 0 })
        return
      }
      takeOlder(entry).catch(() => note(entry, { kind: 'history', phase: 'failed' }))
      send(res, 200, { ok: true, older: olderWaiting(entry) })
      return
    }
    if (req.method === 'POST' && parts[2] === 'day') {
      const entry = sessions.get(id)
      if (!entry || entry.status !== 'CONNECTED' || !entry.sock || isProtectedPhone(entry.phone) || !dayCursor(entry) || entry.dayTimer || entry.historyDraining) {
        send(res, 200, { ok: false })
        return
      }
      takeNextDay(entry).catch(() => note(entry, { kind: 'history', phase: 'failed' }))
      send(res, 200, { ok: true, older: olderWaiting(entry) })
      return
    }
    if (req.method === 'POST' && parts[2] === 'history') {
      readBody(req, 4000, (body) => {
        const entry = sessions.get(id)
        if (!entry || !entry.sock || typeof entry.sock.fetchMessageHistory !== 'function' || !body || !body.id || !body.jid) {
          send(res, 200, { state: 'unavailable' })
          return
        }
        const oldest = { remoteJid: String(body.jid), fromMe: !!body.from_me, id: String(body.id) }
        entry.historyAsk = { jid: String(body.jid), id: String(body.id), state: 'pending' }
        entry.sock.fetchMessageHistory(40, oldest, Number(body.at || 0) * 1000)
          .then(() => send(res, 200, { state: 'pending' }))
          .catch(() => {
            entry.historyAsk.state = 'failed'
            note(entry, { kind: 'history-page', jid: String(body.jid), state: 'failed', count: 0, request_id: String(body.id) })
            send(res, 200, { state: 'failed' })
          })
      })
      return
    }
    if (req.method === 'GET' && parts[2] === 'messages') {
      const entry = sessions.get(id) || { inbox: [] }
      send(res, 200, { messages: entry.inbox || [] })
      return
    }
    if (req.method === 'POST' && parts[2] === 'read') {
      readBody(req, 2000, (body) => {
        if (!body) {
          send(res, 422, { success: false })
          return
        }
        markRead(id, body.to).then((payload) => send(res, 200, payload)).catch(() => {
          send(res, 200, { success: false })
        })
      })
      return
    }
    if (req.method === 'POST' && parts[2] === 'presence') {
      readBody(req, 2000, (body) => {
        if (!body) {
          send(res, 422, { success: false })
          return
        }
        showPresence(id, body.to, body.state).then((payload) => send(res, 200, payload)).catch(() => {
          send(res, 200, { success: false, unsupported: true })
        })
      })
      return
    }
    if (req.method === 'POST' && (parts[2] === 'edit' || parts[2] === 'delete')) {
      readBody(req, 4000, (body) => {
        if (!body || !body.id) {
          send(res, 200, { success: false, unsupported: true })
          return
        }
        changeMessage(id, body.to, body.id, { delete: parts[2] === 'delete', text: body.text }).then((payload) => send(res, 200, payload)).catch(() => {
          send(res, 200, { success: false, unsupported: true, error: 'WhatsApp did not change that message.' })
        })
      })
      return
    }
    if (req.method === 'POST' && parts[2] === 'status') {
      readBody(req, Math.max(12000000, mediaMaxBytes() * 2), (body) => {
        if (!body) {
          send(res, 422, { success: false, error: 'invalid' })
          return
        }
        sendStatus(id, body).then((payload) => send(res, 200, payload)).catch(() => {
          send(res, 200, { success: false, error: 'The status was not posted.' })
        })
      })
      return
    }
    if (req.method === 'POST' && parts[2] === 'send') {
      readBody(req, 4000, (body) => {
        if (!body) {
          send(res, 422, { success: false, error: 'invalid' })
          return
        }
        sendText(id, body.to, body.text, body.quote).then((payload) => send(res, 200, payload)).catch(() => {
          send(res, 200, { success: false, error: 'The message was not sent.' })
        })
      })
      return
    }
    if (req.method === 'POST' && parts[2] === 'send-file') {
      readBody(req, Math.max(12000000, mediaMaxBytes() * 2), (body) => {
        if (!body) {
          send(res, 422, { success: false, error: 'invalid' })
          return
        }
        sendFile(id, body.to, body).then((payload) => send(res, 200, payload)).catch(() => {
          send(res, 200, { success: false, error: 'The file was not sent.' })
        })
      })
      return
    }
    if (req.method === 'GET' && parts[2] === 'groups') {
      groupsFor(id).then((payload) => send(res, 200, payload)).catch(() => {
        send(res, 200, { success: false, error: 'Could not load groups.', groups: [] })
      })
      return
    }
    if (req.method === 'GET' && parts[2] === 'group') {
      groupFor(id, url.searchParams.get('jid') || '').then((payload) => send(res, 200, payload)).catch(() => {
        send(res, 200, { success: false, error: 'Could not read this group.', name: '', participants: [] })
      })
      return
    }
    if (req.method === 'GET' && !parts[2]) {
      const wantQr = url.searchParams.get('qr') === '1'
      const finish = (entry) => {
        const state = entry || { status: 'NOT_CONNECTED', phone: null, qr: null, pairing: null, error: null }
        const ready = !wantQr || state.qr || state.pairing || state.wantPair || state.status === 'CONNECTED' || state.status === 'ERROR'
          ? Promise.resolve()
          : waitForQr(state, 1500)
        ready.then(() => send(res, 200, publicState(state, wantQr)))
      }
      const entry = sessions.get(id)
      if (wantQr && url.searchParams.get('refresh') === '1') {
        forceQr(id).then((payload) => send(res, 200, payload)).catch((error) => {
          const message = error && error.message ? String(error.message).slice(0, 180) : 'The QR code could not be created.'
          send(res, 200, { status: 'ERROR', phone: null, qr: null, qr_age_ms: 0, pairing_code: null, error: message })
        })
        return
      }
      const stale = !entry || !entry.sock || entry.status === 'ERROR' || entry.status === 'DISCONNECTED' || entry.status === 'UNLINKED' || entry.status === 'NOT_CONNECTED'
      if (wantQr && stale) {
        const expected = id.indexOf('p') === 0 ? id.slice(1) : ''
        startSocket(id, expected).then(finish).catch((error) => {
          const message = error && error.message ? String(error.message).slice(0, 180) : 'The QR code could not be created.'
          send(res, 200, { status: 'ERROR', phone: null, qr: null, qr_age_ms: 0, pairing_code: null, error: message })
        })
        return
      }
      finish(entry)
      return
    }
    if (req.method === 'DELETE' && !parts[2]) {
      const entry = sessions.get(id)
      const phone = entry && entry.phone ? entry.phone : (id.indexOf('p') === 0 ? id.slice(1) : '')
      if (isProtectedPhone(phone) || id === 'p237675321739' || id === 'p675321739') {
        send(res, 200, { status: 'CONNECTED', phone: phone || null, qr: null })
        return
      }
      const forget = url.searchParams.get('forget') === '1'
      if (entry) {
        entry.closing = true
        entry.status = 'DISCONNECTED'
        entry.qr = null
        clearTimeout(entry.dayTimer)
        clearTimeout(entry.todayTimer)
        const sock = entry.sock
        entry.sock = null
        if (sock) {
          sock.logout().catch(() => {})
        }
      }
      if (forget) {
        sessions.delete(id)
        starting.delete(id)
        try { fs.rmSync(sessionDir(id), { recursive: true, force: true }) } catch (e) {}
      } else {
        unlinkKeepHistory(sessionDir(id))
      }
      send(res, 200, { status: 'DISCONNECTED', phone: null, qr: null })
      return
    }
  }
  send(res, 404, { error: 'not_found' })
})

ensureDir(sessionRoot)
server.listen(port, '127.0.0.1', () => {
  console.error('mai link listening on ' + port)
  const ids = fs.readdirSync(sessionRoot).filter((id) => {
    if (!sessionKey(id)) return false
    return fs.existsSync(path.join(sessionDir(id), 'creds.json'))
      || fs.existsSync(path.join(sessionDir(id), 'creds.json.enc'))
  })
  ids.forEach((id, index) => {
    setTimeout(() => {
      startSocket(id).catch((error) => {
        const message = error && error.message ? String(error.message).slice(0, 140) : 'boot failed'
        console.error('mai boot ' + id + ' ' + message)
      })
    }, index * 1500)
  })
})
