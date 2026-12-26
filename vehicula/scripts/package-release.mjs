import { createHash } from 'node:crypto'
import { cpSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { execFileSync, spawnSync } from 'node:child_process'

const root = fileURLToPath(new URL('../', import.meta.url))
const packageInfo = JSON.parse(readFileSync(join(root, 'package.json'), 'utf8'))
const version = packageInfo.version
const requireSignature = process.argv.includes('--require-signature')
const outputFlag = process.argv.indexOf('--output')
const output = resolve(outputFlag >= 0 ? process.argv[outputFlag + 1] : join(root, 'dist', `vehicula-${version}-unsigned.tar.gz`))
const signature = join(root, 'appinfo/signature.json')

if (requireSignature && !existsSync(signature)) {
	console.error('Signature Nextcloud requise mais appinfo/signature.json est absent.')
	process.exit(1)
}

const staging = mkdtempSync(join(tmpdir(), 'vehicula-release-'))
const app = join(staging, 'vehicula')
mkdirSync(app, { recursive: true })
const copy = relative => {
	const source = join(root, relative)
	if (!existsSync(source)) return
	cpSync(source, join(app, relative), { recursive: true })
}

try {
	for (const relative of [
		'appinfo', 'css', 'img', 'js', 'lib', 'templates', 'i18n.json',
		'README.md', 'README.fr.md', 'README.de.md', 'README.en.md',
		'CHANGELOG.md', 'SECURITY.md', 'CONTRIBUTING.md', 'VERIFICATION.md',
		'THIRD-PARTY.txt', 'COPYING', 'LICENSE',
	]) copy(relative)
	if (existsSync(signature)) copy('appinfo/signature.json')

	mkdirSync(resolve(output, '..'), { recursive: true })
	rmSync(output, { force: true })
	execFileSync('tar', ['-czf', output, '-C', staging, 'vehicula'], { stdio: 'inherit' })
	const validation = spawnSync(process.execPath, [join(root, 'scripts/validate-release.mjs'), output, ...(requireSignature ? ['--require-signature'] : [])], { stdio: 'inherit' })
	if (validation.status !== 0) process.exit(validation.status || 1)
	const hash = createHash('sha256').update(readFileSync(output)).digest('hex')
	console.log(`Archive: ${output}`)
	console.log(`SHA-256: ${hash}`)
	console.log(existsSync(signature) ? 'Archive avec signature Nextcloud.' : 'Archive NON SIGNÉE : ne pas la soumettre à l’App Store.')
} finally {
	rmSync(staging, { recursive: true, force: true })
}
