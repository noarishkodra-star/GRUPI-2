// Dritare e bukur konfirmimi në vend të dritares së shfletuesit
const dritarja = document.createElement('dialog'); // krijon dritaren
dritarja.className = 'konfirmo-dritare'; // klasa për stil
dritarja.innerHTML = '<div class="konfirmo-ikona">📚</div><h3>Konfirmo veprimin</h3><p></p>' + // ikona, titulli, teksti
  '<button type="button" class="konfirmo-jo">Anulo</button><button type="button" class="konfirmo-po">Po, vazhdo</button>'; // dy butonat
const stili = document.createElement('style'); // stilet e dritares
stili.textContent = `
.konfirmo-dritare{margin:auto;border:0;border-radius:16px;padding:30px;width:min(380px,90vw);text-align:center;background:#fff;color:#172235;box-shadow:0 25px 70px rgba(20,31,45,.3);font-family:'DM Sans',sans-serif}
.konfirmo-dritare::backdrop{background:rgba(16,35,49,.6);backdrop-filter:blur(3px)}
.konfirmo-ikona{font-size:38px}
.konfirmo-dritare h3{font:700 23px 'Playfair Display',serif;margin:8px 0}
.konfirmo-dritare p{margin:0 0 22px;line-height:1.5}
.konfirmo-dritare button{border:0;border-radius:8px;padding:12px 20px;margin:4px;cursor:pointer;font:700 14px 'DM Sans',sans-serif}
.konfirmo-jo{background:#eeece5;color:#172235}
.konfirmo-po{background:#1fa8a8;color:#102331}`;
document.head.appendChild(stili); // shton stilet në faqe
document.body.appendChild(dritarja); // shton dritaren në faqe

let formulari = null, butoni = null; // formulari që pret konfirmim
document.addEventListener('submit', (e) => { // kap dërgimin e çdo formulari
  const f = e.target;
  if (!f.dataset.konfirmo || f.dataset.pranuar) return; // pa konfirmim ose i pranuar
  e.preventDefault(); // ndal dërgimin
  formulari = f; // ruan formularin
  butoni = e.submitter; // ruan butonin e shtypur
  dritarja.querySelector('p').textContent = f.dataset.konfirmo; // vendos pyetjen
  dritarja.showModal(); // hap dritaren
});
dritarja.querySelector('.konfirmo-jo').onclick = () => dritarja.close(); // anulo
dritarja.querySelector('.konfirmo-po').onclick = () => { // prano
  dritarja.close();
  formulari.dataset.pranuar = '1'; // mos pyet përsëri
  formulari.requestSubmit(butoni); // dërgo bashkë me vlerën e butonit
};
