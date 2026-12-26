import { existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = fileURLToPath(new URL('../', import.meta.url))
const manifestPath = join(root, 'i18n.json')
const directory = join(root, 'i18n')
const check = process.argv.includes('--check')
const readJson = path => JSON.parse(readFileSync(path, 'utf8'))
const manifest = readJson(manifestPath)
const source = manifest.source || 'en'
const fallback = manifest.fallback || source
const files = readdirSync(directory).filter(file => file.endsWith('.json')).sort()
const tables = {}

for (const file of files) {
	const language = file.slice(0, -5)
	if (!/^[a-z]{2}(?:[-_][A-Za-z]{2})?$/.test(language)) {
		throw new Error(`Code de langue invalide: ${file}`)
	}
	const table = readJson(join(directory, file))
	if (!table || Array.isArray(table) || typeof table !== 'object') {
		throw new Error(`Fichier de traduction invalide: ${file}`)
	}
	for (const [key, value] of Object.entries(table)) {
		if (typeof value !== 'string' || (language === source && !value.trim())) {
			throw new Error(`Valeur invalide pour ${language}/${key}`)
		}
	}
	tables[language] = table
}

if (!tables[source]) throw new Error(`Langue source absente: ${source}`)
if (!tables[fallback]) throw new Error(`Langue de repli absente: ${fallback}`)
const sourceKeys = Object.keys(tables[source])
for (const [language, table] of Object.entries(tables)) {
	for (const key of Object.keys(table)) {
		if (!sourceKeys.includes(key)) throw new Error(`Clé inconnue dans ${language}: ${key}`)
	}
}

const configured = Array.isArray(manifest.languages) ? manifest.languages.filter(language => typeof language === 'string') : []
const languages = [...new Set([...configured, ...Object.keys(tables), source, fallback])].filter(language => tables[language])
const rows = Object.fromEntries(sourceKeys.map(key => [
	key,
	languages.map(language => tables[language][key] || tables[fallback][key] || tables[source][key]),
]))
const nextManifest = { ...manifest, languages }
const manifestOutput = JSON.stringify(nextManifest, null, 2) + '\n'
const moduleOutput = `export const languages = ${JSON.stringify(languages)}\nexport const sourceLanguage = ${JSON.stringify(source)}\nexport const fallbackLanguage = ${JSON.stringify(fallback)}\nexport const strings = ${JSON.stringify(rows, null, 2)}\n`

function update(path, content) {
	if (existsSync(path) && readFileSync(path, 'utf8') === content) return
	if (check) throw new Error(`Fichier à régénérer: ${path}`)
	writeFileSync(path, content)
}

update(manifestPath, manifestOutput)
update(join(root, 'src/strings.js'), moduleOutput)
if (!check) console.log(`L10n: ${sourceKeys.length} clés, ${languages.length} langues (${languages.join(', ')})`)
