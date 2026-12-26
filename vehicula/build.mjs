import { readFileSync, writeFileSync, readdirSync } from 'node:fs'
import { build } from 'esbuild'
import { parse, compileScript } from '@vue/compiler-sfc'
const { descriptor, errors } = parse(readFileSync('src/App.vue', 'utf8'))
if (errors.length) throw errors[0]
const script = compileScript(descriptor, { id: 'vehicula', inlineTemplate: true })
const bundle = await build({
	metafile: true,
	stdin: {
		contents:
			script.content.replace('export default {', 'const Root = {') + '\ncreateApp(Root).mount("#vehicula")',
		resolveDir: 'src',
	},
	outfile: 'js/main.js',
	bundle: true,
	minify: true,
	legalComments: 'eof',
	target: 'es2021',
	define: {
		'process.env.NODE_ENV': '"production"',
		__VUE_OPTIONS_API__: 'false',
		__VUE_PROD_DEVTOOLS__: 'false',
		__VUE_PROD_HYDRATION_MISMATCH_DETAILS__: 'false',
	},
})
await build({
	entryPoints: ['src/style.css'],
	outfile: 'css/main.css',
	minify: true,
	supported: { nesting: false },
	target: 'es2021',
})

// Preserve the notices of libraries included in the browser bundle.
const names = new Set(Object.keys(bundle.metafile.inputs)
	.map(path => path.match(/^node_modules\/(?:@[^/]+\/)?[^/]+/)?.[0])
	.filter(Boolean))
let text = 'Vehicula — Third-party notices\n'
for (const name of [...names].sort()) {
	const pkg = JSON.parse(readFileSync(name + '/package.json', 'utf8'))
	text += '\n' + pkg.name + ' ' + pkg.version + ' (' + pkg.license + ')\n'
	const license = readdirSync(name).find(f => /^(license|licence|copying)(\.txt|\.md)?$/i.test(f))
	if (license) text += readFileSync(name + '/' + license, 'utf8') + '\n'
}
writeFileSync('THIRD-PARTY.txt', text.trimEnd() + '\n')
