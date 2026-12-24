// Node.js: jalankan JavaScript halaman asli dengan DOM minimal dan API localhost.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const path = require('node:path');
process.chdir(path.join(__dirname, '..'));
const master = JSON.parse(execFileSync('C:/xampp/php/php.exe', ['-r', 'require "koneksi.php"; echo json_encode($conn->query("SELECT id, uraian, perangkat_daerah, harga, tipe FROM usulan_musrenbang ORDER BY id")->fetch_all(MYSQLI_ASSOC));'], {encoding:'utf8'}));

function dom() {
    const elements = {};
    function element() {
        return {
            value:'', disabled:false, options:[], dataset:{}, style:{}, listeners:{},
            classList:{add(){}, remove(){}, toggle(){}},
            set innerHTML(v) { this.options = []; this.html = v; },
            get innerHTML() { return this.html || ''; },
            appendChild(o) { this.options.push(o); },
            addEventListener(event, fn) { this.listeners[event] = fn; },
            getAttribute() { return '1000'; },
            querySelector() { return element(); }
        };
    }
    return {elements, document:{getElementById(id) { return elements[id] ||= element(); }, querySelectorAll() { return []; }, createElement:element, addEventListener(){}}};
}
async function main() {
    const rw = dom();
    let pending = [];
    const context = vm.createContext({document:rw.document, console, Intl, setTimeout,
        fetch(url) { const result = fetch('http://localhost/musren/' + url); pending.push(result); return result; }
    });
    const code = fs.readFileSync('index.php','utf8').match(/<script>\s*(\(function\(\)[\s\S]*?)<\/script>/)[1];
    vm.runInContext(code, context);
    async function waitFor(predicate) {
        for (let i=0; i<100; i++) { if (predicate()) return; await new Promise(r=>setTimeout(r,20)); }
        throw Error('UI asynchronous update timed out');
    }
    await waitFor(()=>!rw.elements.perangkat.disabled);
    for (const [jenis, tipe] of [['rt','RTB'], ['musrenbang','Musrenbang'], ['rt','RTB']]) {
        rw.elements.jenis_usulan.value = jenis;
        rw.elements.jenis_usulan.listeners.change();
        assert.equal(rw.elements.usulan_id.value, '');
        await waitFor(()=>!rw.elements.perangkat.disabled);
        const expected = master.filter(r=>r.tipe===tipe);
        assert.deepEqual(rw.elements.perangkat.options.map(o=>o.value).sort(), [...new Set(expected.map(r=>r.perangkat_daerah))].sort());
        for (const opd of rw.elements.perangkat.options.map(o=>o.value)) {
            rw.elements.perangkat.value = opd;
            rw.elements.perangkat.listeners.change();
            await waitFor(()=>!rw.elements.uraian.disabled);
            assert.deepEqual(rw.elements.list_uraian.options.map(o=>Number(o.dataset.id)), expected.filter(r=>r.perangkat_daerah===opd).map(r=>Number(r.id)));
        }
        console.log('PASS: Form RW ' + jenis + ' hanya menampilkan seluruh master ' + tipe);
    }
    const admin = dom();
    const adminContext = vm.createContext({document:admin.document, console, setTimeout});
    const adminCode = fs.readFileSync('kelurahan/index.php','utf8').match(/<script>\s*(\/\* ==============================\s+DATA DUKUNG[\s\S]*?)<\/script>/)[1].replace('<?= json_encode($all_usulan) ?>', JSON.stringify(master));
    vm.runInContext(adminCode, adminContext);
    for (const [jenis, tipe] of [['rt','RTB'], ['musrenbang','Musrenbang'], ['rt','RTB']]) {
        admin.document.getElementById('f_jenis').value = jenis;
        vm.runInContext('toggleRtField()', adminContext);
        for (const opd of admin.elements.f_perangkat.options.map(o=>o.value)) {
            admin.elements.f_perangkat.value = opd;
            vm.runInContext('loadUraian()', adminContext);
            assert.deepEqual(admin.elements.f_usulan_id.options.map(o=>Number(o.value)), master.filter(r=>r.tipe===tipe && r.perangkat_daerah===opd).map(r=>Number(r.id)));
        }
        console.log('PASS: Form kelurahan ' + jenis + ' hanya menampilkan seluruh master ' + tipe);
    }
}
main().catch(e=>{console.error(e); process.exitCode=1;});
