// scripts/generate-csp-declaration.cjs — single client declaration for company service providers
// Usage: node generate-csp-declaration.cjs <data.json> <out.docx>
'use strict';

const fs = require('fs');
const {
    Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell,
    AlignmentType, BorderStyle, WidthType, ShadingType,
} = require('docx');

const [dataFile, outFile] = process.argv.slice(2);
if (!dataFile || !outFile) { console.error('Usage: generate-csp-declaration.cjs <data.json> <out.docx>'); process.exit(1); }
const d = JSON.parse(fs.readFileSync(dataFile, 'utf8'));
const individual = d.client_type === 'individual';

const BLUE = '0e4d8a';
const run = (text, o = {}) => new TextRun({ text: String(text ?? ''), size: 21, font: 'Calibri', ...o });
const para = (children, o = {}) => new Paragraph({ children: [].concat(children), spacing: { after: 100 }, ...o });
const line = { style: BorderStyle.SINGLE, size: 4, color: 'cbd5e1' };
const none = { style: BorderStyle.NONE, size: 0, color: 'ffffff' };

const WIDTH = 9746;   // A4 text width in DXA with the margins below
const cell = (width, children, extra = {}) => new TableCell({
    width: { size: width, type: WidthType.DXA },
    margins: { top: 60, bottom: 60, left: 120, right: 120 },
    children,
    ...extra,
});

const details = individual
    ? [['Full name', d.client_name], ['Passport / Emirates ID', d.trade_license], ['Nationality', d.director_nationality || d.country]]
    : [['Entity name', d.client_name], ['Trade licence / registration no.', d.trade_license], ['Country of incorporation', d.country], ['Authorised signatory', d.signatory_name]];

const detailTable = new Table({
    width: { size: WIDTH, type: WidthType.DXA },
    columnWidths: [3200, WIDTH - 3200],
    borders: { top: line, bottom: line, left: line, right: line, insideHorizontal: line, insideVertical: line },
    rows: details.map(([label, value]) => new TableRow({ children: [
        cell(3200, [new Paragraph({ children: [run(label, { bold: true })] })], { shading: { type: ShadingType.CLEAR, fill: 'f1f5f9' } }),
        cell(WIDTH - 3200, [new Paragraph({ children: [run(value || '—')] })]),
    ] })),
});

const signature = (title, name, rows) => [
    para(run(title, { bold: true, color: BLUE })),
    para(run('Signature: ______________________'), { spacing: { before: 240, after: 120 } }),
    para(run('Name: ' + (name || '______________________'))),
    ...rows.map(r => para(run(r))),
    para(run('Date: ______________________')),
];

const children = [
    para(run(d.entity_name, { bold: true, size: 32, color: BLUE }), { alignment: AlignmentType.CENTER, spacing: { after: 40 } }),
    para(run(d.entity_address || '', { size: 18, color: '64748b' }), { alignment: AlignmentType.CENTER }),
    para(run(d.title.toUpperCase(), { bold: true, size: 28 }), {
        alignment: AlignmentType.CENTER,
        spacing: { before: 200, after: 200 },
        border: { top: { style: BorderStyle.SINGLE, size: 12, color: BLUE, space: 8 } },
    }),
    detailTable,
    para(run(individual
        ? `I, ${d.client_name}, declare to ${d.entity_name} that:`
        : `I, ${d.signatory_name || '______________'}, authorised to sign for ${d.client_name} ("the Client"), declare to ${d.entity_name} that:`),
        { spacing: { before: 240, after: 160 } }),
    ...d.clauses.map(([heading, text], i) => para(
        [run(`${i + 1}.  ${heading}. `, { bold: true }), run(text)],
        { alignment: AlignmentType.JUSTIFIED, indent: { left: 360, hanging: 360 }, spacing: { after: 130 } },
    )),
    para(run(`I understand that ${d.entity_name} relies on this declaration to meet its obligations under the UAE laws on anti-money laundering, counter-terrorist financing and proliferation financing, that false or misleading information may be an offence, and that the business relationship may be ended and reports made to the authorities.`),
        { alignment: AlignmentType.JUSTIFIED, spacing: { before: 120, after: 320 } }),
    new Table({
        width: { size: WIDTH, type: WidthType.DXA },
        columnWidths: [WIDTH / 2, WIDTH / 2],
        borders: { top: none, bottom: none, left: none, right: none, insideHorizontal: none, insideVertical: none },
        rows: [new TableRow({ children: [
            cell(WIDTH / 2, signature(individual ? 'Client' : 'For the Client', individual ? d.client_name : d.signatory_name,
                individual ? [] : ['Position: ' + (d.signatory_title || 'Authorised Signatory'), 'Company stamp:'])),
            cell(WIDTH / 2, signature('Received by (Compliance Officer)', d.mlro_name, [])),
        ] })],
    }),
];

const doc = new Document({ sections: [{ properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1000, bottom: 1000, left: 1080, right: 1080 } } }, children }] });
Packer.toBuffer(doc).then(buf => { fs.writeFileSync(outFile, buf); console.log('OK'); })
    .catch(err => { console.error(err.message); process.exit(1); });
