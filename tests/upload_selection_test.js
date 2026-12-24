const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const elements = {};
function el() {
    return {listeners:{}, options:[], dataset:{}, style:{}, classList:{add(){},remove(){},toggle(){}},
        addEventListener(e,f){this.listeners[e]=f;}, appendChild(){}, querySelector(){return el();},
        getAttribute(){return '100';}, value:''};
}
const input = el(); input.files=[];
Object.defineProperty(input,'value',{set(v){if(v==='')this.files=[];},get(){return '';}});
elements.gambarInput=input;
class DataTransfer { constructor(){this.files=[];this.items={add:f=>this.files.push(f)};} }
class FileReader { readAsDataURL(){} }
const document={getElementById(id){return elements[id] ||= el();},querySelectorAll(){return [];},createElement:el};
const code=fs.readFileSync(process.argv[2] || 'index.php','utf8').match(/<script>\s*(\(function\(\)[\s\S]*?)<\/script>/)[1];
vm.runInNewContext(code,{document,DataTransfer,FileReader,Intl,setTimeout,fetch:()=>Promise.resolve({json:()=>Promise.resolve([])})});
const photo={name:'upload-test.png',type:'image/png'};
input.files=[photo]; input.listeners.change();
assert.equal(input.files.length,1,'Foto yang dipilih harus tetap terlampir saat submit');
assert.equal(input.files[0],photo);
console.log('PASS: Foto yang dipilih tetap terlampir pada input multipart');
