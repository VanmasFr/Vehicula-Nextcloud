import assert from 'node:assert/strict'
import * as XLSX from 'xlsx'
import JSZip from 'jszip'

const tables = [
	{ name: 'Véhicules', rows: [['Immatriculation', 'Marque', 'Note'], ['ABC-123', 'Vanmas', 'Été'], ['=1+1', 'Test', '=2+2']] },
	{ name: 'Coûts', rows: [['Véhicule', 'Total'], ['ABC-123', 1000]] },
]
const book = XLSX.utils.book_new()
for (const [index, table] of tables.entries()) {
	XLSX.utils.book_append_sheet(book, XLSX.utils.aoa_to_sheet(table.rows), `${table.name} ${index + 1}`)
}

for (const format of ['xlsx', 'ods']) {
	const output = XLSX.write(book, { type: 'buffer', bookType: format })
	const reread = XLSX.read(output, { type: 'buffer' })
	assert.equal(reread.SheetNames.length, tables.length)
	const first = XLSX.utils.sheet_to_json(reread.Sheets[reread.SheetNames[0]], { header: 1 })
	assert.equal(first[0][0], 'Immatriculation')
	assert.equal(first[1][1], 'Vanmas')
	console.log(`${format}: ${output.length} octets, ${reread.SheetNames.length} feuilles`)
}

const sheet = book.Sheets[book.SheetNames[0]]
for (const key of Object.keys(sheet)) {
	const cell = sheet[key]
	if (cell?.t === 's' && /^[\s]*[=+@-]/.test(cell.v)) cell.v = `'${cell.v}`
}
const csv = XLSX.utils.sheet_to_csv(sheet, { FS: ';' })
assert.ok(csv.includes("'=1+1"))
assert.ok(csv.includes("'=2+2"))
const zip = new JSZip()
zip.file('export.csv', csv)
const archive = await zip.generateAsync({ type: 'nodebuffer' })
const reopened = await JSZip.loadAsync(archive)
assert.ok(reopened.file('export.csv'))
console.log('CSV et archive ZIP: OK')
