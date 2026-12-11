
// Dritare e personalizuar për konfirmimin e veprimeve

// Krijon një element dialog që do të shërbejë si dritare konfirmimi
const dritarja = document.createElement('dialog');

// I cakton klasën CSS për t'i dhënë pamjen e dëshiruar
dritarja.className = 'konfirmo-dritare';

// Vendos përmbajtjen HTML të dritares:
// ikonën, titullin, paragrafin dhe dy butonat
dritarja.innerHTML =
  '<div class="konfirmo-ikona">📚</div><h3>Konfirmo veprimin</h3><p></p>' +
  '<button type="button" class="konfirmo-jo">Anulo</button><button type="button" class="konfirmo-po">Po, vazhdo</button>';

// Krijon një element style për dizajnin e dritares
const stili = document.createElement('style');

// Vendos rregullat CSS për pamjen e dritares
stili.textContent = `

/* Dizajni kryesor i dritares së konfirmimit */
.konfirmo-dritare{
  margin:auto;
  border:0;
  border-radius:16px;
  padding:30px;
  width:min(380px,90vw);
  text-align:center;
  background:#fff;
  color:#172235;
  box-shadow:0 25px 70px rgba(20,31,45,.3);
  font-family:'DM Sans',sans-serif
}

/* Sfondi i errët që shfaqet prapa dritares */
.konfirmo-dritare::backdrop{
  background:rgba(16,35,49,.6);
  backdrop-filter:blur(3px)
}

/* Madhësia e ikonës së bibliotekës */
.konfirmo-ikona{
  font-size:38px
}

/* Dizajni i titullit të dritares */
.konfirmo-dritare h3{
  font:700 23px 'Playfair Display',serif;
  margin:8px 0
}

/* Hapësira dhe lartësia e rreshtave të mesazhit */
.konfirmo-dritare p{
  margin:0 0 22px;
  line-height:1.5
}

/* Stili i përbashkët për të dy butonat */
.konfirmo-dritare button{
  border:0;
  border-radius:8px;
  padding:12px 20px;
  margin:4px;
  cursor:pointer;
  font:700 14px 'DM Sans',sans-serif
}

/* Ngjyra dhe teksti i butonit Anulo */
.konfirmo-jo{
  background:#eeece5;
  color:#172235
}

/* Ngjyra dhe teksti i butonit Po, vazhdo */
.konfirmo-po{
  background:#1fa8a8;
  color:#102331
}`;

// Shton stilet CSS në dokumentin HTML
document.head.appendChild(stili);

// Shton dritaren e konfirmimit në trupin e faqes
document.body.appendChild(dritarja);

// Krijon dy variabla për të ruajtur formularin dhe butonin
let formulari = null, butoni = null;

// Dëgjon ngjarjen e dërgimit të çdo formulari në faqe
document.addEventListener('submit', (e) => {

  // Merr formularin që po dërgohet
  const f = e.target;

  // Nëse formulari nuk kërkon konfirmim ose është pranuar më parë,
  // ndërpret funksionin dhe lejon vazhdimin normal
  if (!f.dataset.konfirmo || f.dataset.pranuar) return;

  // Ndalon përkohësisht dërgimin normal të formularit
  e.preventDefault();

  // Ruajnë formularin që kërkon konfirmim
  formulari = f;

  // Ruajnë butonin që përdoruesi ka shtypur
  butoni = e.submitter;

  // Vendos tekstin e konfirmimit brenda paragrafit të dritares
  dritarja.querySelector('p').textContent = f.dataset.konfirmo;

  // Hap dritaren e konfirmimit në modalitet
  dritarja.showModal();
});

// Kur klikohet butoni Anulo, mbyllet dritarja pa dërguar formularin
dritarja.querySelector('.konfirmo-jo').onclick = () => dritarja.close();

// Kur klikohet butoni Po, vazhdo, ekzekutohet ky funksion
dritarja.querySelector('.konfirmo-po').onclick = () => {

  // Mbyll dritaren e konfirmimit
  dritarja.close();

  // Shënon formularin si të pranuar që të mos kërkojë konfirmim përsëri
  formulari.dataset.pranuar = '1';

  // Dërgon formularin duke ruajtur edhe butonin që ishte shtypur
  formulari.requestSubmit(butoni);
};
