import fs from 'fs'
import path from 'path'
import { fileURLToPath } from 'url'

const root = path.dirname(fileURLToPath(import.meta.url))
const file = path.join(root, 'node_modules/@whiskeysockets/baileys/lib/Socket/chats.js')
if (!fs.existsSync(file)) {
  process.exit(0)
}
const source = fs.readFileSync(file, 'utf8')
const original = `logger.info('doing initial app state sync');
                await resyncAppState(Types_1.ALL_WA_PATCH_NAMES, true);
                const accountSyncCounter = (authState.creds.accountSyncCounter || 0) + 1;
                ev.emit('creds.update', { accountSyncCounter });
                if (needToFlushWithAppStateSync) {
                    logger.debug('flushing with app state sync');
                    ev.flush();
                }`
const deferred = `logger.info('session accepted; chat sync waits for the inbox');
                const accountSyncCounter = (authState.creds.accountSyncCounter || 0) + 1;
                ev.emit('creds.update', { accountSyncCounter });
                if (needToFlushWithAppStateSync) {
                    ev.flush();
                }`
if (source.includes(original)) {
  fs.writeFileSync(file, source.replace(original, deferred))
} else if (!source.includes(deferred)) {
  console.error('baileys login patch did not match')
  process.exit(1)
}

const socketFile = path.join(root, 'node_modules/@whiskeysockets/baileys/lib/Socket/socket.js')
if (!fs.existsSync(socketFile)) process.exit(0)
const socket = fs.readFileSync(socketFile, 'utf8')
const nonce = `tag: 'link_code_pairing_nonce',
                            attrs: {},
                            content: '0'`
const nonceFixed = `tag: 'link_code_pairing_nonce',
                            attrs: {},
                            content: (0, crypto_1.randomBytes)(32)`
if (socket.includes(nonceFixed)) process.exit(0)
if (!socket.includes(nonce)) {
  console.error('baileys pairing nonce patch did not match')
  process.exit(1)
}
fs.writeFileSync(socketFile, socket.replace(nonce, nonceFixed))
