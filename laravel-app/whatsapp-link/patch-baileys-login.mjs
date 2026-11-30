import fs from 'fs'
import path from 'path'
import { fileURLToPath } from 'url'

const file = path.join(path.dirname(fileURLToPath(import.meta.url)), 'node_modules/@whiskeysockets/baileys/lib/Socket/chats.js')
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
if (source.includes(deferred)) {
  process.exit(0)
}
if (!source.includes(original)) {
  console.error('baileys login patch did not match')
  process.exit(1)
}
fs.writeFileSync(file, source.replace(original, deferred))
