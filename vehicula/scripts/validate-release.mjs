import { createHash } from 'node:crypto'
import { existsSync, readFileSync, statSync } from 'node:fs'
import { join, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { execFileSync, spawnSync } from 'node:child_process'

const root = fileURLToPath(new URL('../', import.meta.url))
const failures = []
const check = (condition, message) => { if (!condition) failures.push(message) }
const read = path => readFileSync(join(root, path), 'utf8')
const packageInfo = JSON.parse(read('package.json'))
const version = packageInfo.version
const info = read('appinfo/info.xml')
const changelog = read('CHANGELOG.md')
const escapedVersion = version.replaceAll('.', '\\.')

check(info.includes(`<version>${version}</version>`), `Version info.xml différente de ${version}`)
check(info.includes('<licence>AGPL-3.0-or-later</licence>'), 'Licence SPDX incorrecte')
check(info.includes('mail="vanmas@ecomail.fr"'), 'Contact auteur absent')
check(info.includes('https://github.com/VanmasFr/Vehicula-Nextcloud/issues'), 'URL du suivi de bugs incorrecte')
check(new RegExp(`^## \\[?${escapedVersion}\\]?(?:\\s|-)`, 'm').test(changelog), `Entrée CHANGELOG absente pour ${version}`)

for (const file of [
	'appinfo/info.xml', 'appinfo/routes.php', 'js/main.js', 'css/main.css', 'i18n.json',
	'README.md', 'CHANGELOG.md', 'SECURITY.md', 'CONTRIBUTING.md',
	'vendor/xlsx-0.20.3.tgz', 'vendor/xlsx-0.20.3.tgz.sha256',
]) check(existsSync(join(root, file)), `Fichier requis absent: ${file}`)

const manifest = JSON.parse(read('i18n.json'))
check(Boolean(manifest.source), 'Langue source absente du manifeste')
check(Boolean(manifest.fallback), 'Langue de repli absente du manifeste')
check(Array.isArray(manifest.languages) && manifest.languages.length > 0, 'Langues absentes du manifeste')
for (const language of manifest.languages || []) {
	check(existsSync(join(root, 'i18n', `${language}.json`)), `Fichier de langue absent: ${language}`)
}

const vendor = join(root, 'vendor/xlsx-0.20.3.tgz')
if (existsSync(vendor)) {
	const expected = read('vendor/xlsx-0.20.3.tgz.sha256').trim().split(/\s+/)[0]
	const actual = createHash('sha256').update(readFileSync(vendor)).digest('hex')
	check(actual === expected, 'Empreinte SheetJS incorrecte')
}

const sync = spawnSync(process.execPath, [join(root, 'scripts/sync-l10n.mjs'), '--check'], { stdio: 'inherit' })
check(sync.status === 0, 'Les fichiers de traduction générés ne sont pas à jour')

const images = join(root, '../docs/images')
if (existsSync(images)) {
	for (const name of ['vehicles.png', 'dashboard.png', 'costs.png', 'calendar.png', 'permissions.png']) {
		const path = join(images, name)
		check(existsSync(path), `Capture absente: ${name}`)
		if (existsSync(path)) check(statSync(path).size <= 2 * 1024 * 1024, `Capture trop lourde: ${name}`)
	}
}

const archive = process.argv[2]
if (archive) {
	const path = resolve(archive)
	check(existsSync(path), `Archive absente: ${path}`)
	if (existsSync(path)) {
		const entries = execFileSync('tar', ['-tzf', path], { encoding: 'utf8' }).trim().split('\n').filter(Boolean)
		check(entries.length > 0, 'Archive vide')
		check(entries.every(entry => entry === 'vehicula' || entry.startsWith('vehicula/')), 'Racine d’archive incorrecte')
		check(entries.every(entry => !entry.includes('..') && !entry.includes('node_modules') && !entry.includes('/.git')), 'Fichier interdit dans l’archive')
		for (const required of ['vehicula/appinfo/info.xml', 'vehicula/CHANGELOG.md', 'vehicula/SECURITY.md', 'vehicula/i18n.json']) {
			check(entries.includes(required), `Entrée requise absente de l’archive: ${required}`)
		}
		if (process.argv.includes('--require-signature')) {
			check(entries.includes('vehicula/appinfo/signature.json'), 'Signature Nextcloud absente')
		}
	}
}

if (failures.length) {
	console.error(failures.map(failure => `ERROR: ${failure}`).join('\n'))
	process.exit(1)
}
console.log(`Validation release ${version}: OK`)
