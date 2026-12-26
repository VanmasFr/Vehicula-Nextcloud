import * as XLSX from 'xlsx'
import JSZip from 'jszip'
export function download(data,name,type='application/octet-stream') {
 const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([data],{type}));a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),30000)
}
const escape=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))
export async function exportTables(format,tables,files=[],json=null){
 const zip=new JSZip();let output
 if(format==='json')output=JSON.stringify(json??tables,null,2)
 else if(format==='html')output='<!doctype html><meta charset="utf-8"><title>Vehicula</title><style>body{font:14px system-ui}table{border-collapse:collapse;margin:24px 0}td,th{border:1px solid #ccc;padding:8px}</style>'+tables.map(t=>'<h2>'+escape(t.name)+'</h2><table>'+t.rows.map(row=>'<tr>'+row.map(v=>'<td>'+escape(v)+'</td>').join('')+'</tr>').join('')+'</table>').join('')
 else {const book=XLSX.utils.book_new();for(const [i,t] of tables.entries())XLSX.utils.book_append_sheet(book,XLSX.utils.aoa_to_sheet(t.rows),t.name.replace(/[\\/?*\[\]:]/g,'').slice(0,25)+' '+(i+1));
 if(format==='csv'){
 for(const name of book.SheetNames){const sheet=book.Sheets[name];for(const k of Object.keys(sheet)){const c=sheet[k];if(c?.t==='s'&&/^[\s]*[=+@-]/.test(c.v))c.v="'"+c.v}zip.file(name+'.csv','\ufeff'+XLSX.utils.sheet_to_csv(sheet,{FS:';'}))}
 }else output=XLSX.write(book,{type:'array',bookType:format})}
 if(output)zip.file('Vehicula.'+format,output)
 for(const f of files){const response=await f.load();zip.file('files/'+f.name,response.data)}
 if(files.length||format==='csv')download(await zip.generateAsync({type:'uint8array'}),'Vehicula.zip','application/zip');else download(output,'Vehicula.'+format)
}
