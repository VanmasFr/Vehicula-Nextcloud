import { jsPDF } from 'jspdf'
import { autoTable } from 'jspdf-autotable'

export function pdf(title, subtitle, tables, name) {
	const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' })
	const clean = (v) =>
		String(v ?? '')
			.replace(/[\u202f\u00a0]/g, ' ')
			.replace(/[\u2010-\u2015]/g, '-')
	doc.setFillColor(0, 100, 162).rect(0, 0, 297, 3, 'F')
	doc.setFont('helvetica', 'bold').setFontSize(18).setTextColor(14, 56, 86).text(clean(title), 14, 18)
	doc
		.setFont('helvetica', 'normal')
		.setFontSize(10)
		.setTextColor(74, 89, 105)
		.text(clean(subtitle).slice(0, 135), 14, 26)
	let y = 33
	for (const [head, body] of tables) {
		autoTable(doc, {
			startY: y,
			head: [head.map(clean)],
			body: body.map((row) => row.map(clean)),
			styles: { cellPadding: 3, fontSize: 9 },
			headStyles: { fillColor: [0, 107, 167] },
			margin: { bottom: 18 },
			rowPageBreak: 'avoid',
		})
		y = doc.lastAutoTable.finalY + 8
	}
	const n = doc.getNumberOfPages()
	for (let p = 1; p <= n; p++) {
		doc
			.setPage(p)
			.setFontSize(9)
			.setTextColor(93, 105, 117)
			.text('Vehicula', 14, 201)
			.text(p + ' / ' + n, 282, 201, { align: 'right' })
	}
	doc.save('Vehicula-' + name + '.pdf')
}
export function csv(rows, year) {
	const quote = (value) => {
		let s = String(value ?? '')
		if (/^[\s]*[=+@-]/.test(s)) s = "'" + s
		return '"' + s.replaceAll('"', '""') + '"'
	}
	const blob = new Blob(['\ufeff' + rows.map((r) => r.map(quote).join(';')).join('\r\n')], {
		type: 'text/csv;charset=utf-8',
	})
	const link = document.createElement('a')
	link.href = URL.createObjectURL(blob)
	link.download = 'Vehicula-' + year + '.csv'
	link.click()
	setTimeout(() => URL.revokeObjectURL(link.href), 30000)
}
