const cSel = document.getElementById('course');
const gSel = document.getElementById('group');
const dateEl = document.getElementById('date');
const rows = document.getElementById('rows');
const info = document.getElementById('info');
const pdfLink = document.getElementById('pdfLink');

const PDFS = {
  '2026-09-21': {1:'https://disk.360.yandex.ru/i/Yjj4U3im3T85xw',2:'https://disk.360.yandex.ru/i/z-lC3cCNKAHPKQ',3:'https://disk.360.yandex.ru/i/CflM2yqjoEc97Q',4:'https://disk.360.yandex.ru/i/CXmfI_cKJP8pvQ'},
  '2026-09-14': {1:'https://disk.360.yandex.ru/i/xb4oIxEbEeYMXQ',2:'https://disk.360.yandex.ru/i/GOP2MFZumSCMQQ',3:'https://disk.360.yandex.ru/i/Ysu8HEjwzi6fpg',4:'https://disk.360.yandex.ru/i/E-Sfyo45VRTDiQ'}
};
function weekKey(dateStr) {
  return (dateStr >= '2026-09-21') ? '2026-09-21' : '2026-09-14';
}

const DEMO_GROUPS = [
  {id:1,name:'190-\u041f\u041e\u0414(\u043a)',course:1},{id:2,name:'191-\u0420\u041f\u041e',course:1},{id:3,name:'192-\u041f\u0421\u041e',course:1},
  {id:4,name:'193-\u0420\u041f\u041e',course:1},{id:5,name:'194-\u0420\u041f\u041e',course:1},{id:6,name:'195-\u0422\u0412',course:1},
  {id:7,name:'196-\u0411',course:1},{id:8,name:'197-\u041f\u0421\u041e(\u043a)',course:1},{id:9,name:'198-\u041f\u0421\u041e(\u043a)',course:1},{id:10,name:'199-\u0425\u041a',course:1}
];
const DEMO_LESSONS = [
  {lesson_num:1,subject:'\u0412\u0432. \u0432 \u0441\u043f\u0435\u0446.',teacher:'—',room:'—',is_replacement:false},
  {lesson_num:2,subject:'\u041b\u0438\u0442\u0435\u0440\u0430\u0442\u0443\u0440\u0430',teacher:'—',room:'—',is_replacement:false},
  {lesson_num:3,subject:'\u0418\u0441\u0442\u043e\u0440\u0438\u044f',teacher:'—',room:'—',is_replacement:false},
  {lesson_num:4,subject:'\u041c\u0430\u0442\u0435\u043c\u0430\u0442\u0438\u043a\u0430',teacher:'—',room:'—',is_replacement:true}
];
let ALL_GROUPS = [];
let demoMode = false;
const BELLS = {1:'08:30\u201310:05',2:'10:15\u201311:50',3:'12:50\u201314:25',4:'14:35\u201316:10',5:'16:15\u201317:40',6:'17:45\u201319:10',7:'19:20\u201320:45'};
function bellTime(n) { return BELLS[n] || ''; }
function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
}

dateEl.value = new URLSearchParams(location.search).get('date') || '2026-09-21';

function renderCourseGroups() {
  const c = parseInt(cSel.value, 10);
  const list = ALL_GROUPS.filter(g => parseInt(g.course, 10) === c);
  if (list.length) {
    gSel.innerHTML = list.map(g => '<option value="' + escapeHtml(g.id) + '">' + escapeHtml(g.name) + '</option>').join('');
    gSel.disabled = false;
  } else {
    gSel.innerHTML = '<option value="">-- \u0433\u0440\u0443\u043f\u043f\u044b \u0432 PDF --</option>';
    gSel.disabled = true;
  }
  const wk = weekKey(dateEl.value || '2026-09-21');
  const url = (PDFS[wk] && PDFS[wk][c]) || '#';
  pdfLink.innerHTML = escapeHtml('\u041a\u0443\u0440\u0441 ' + c + ', \u043d\u0435\u0434\u0435\u043b\u044f ' + wk) + ': <a href="' + escapeHtml(url) + '" target="_blank">' + escapeHtml('\u043e\u0442\u043a\u0440\u044b\u0442\u044c PDF-\u043e\u0440\u0438\u0433\u0438\u043d\u0430\u043b \u0415\u042d\u0422\u041a') + '</a>';
}

async function loadGroups() {
  try {
    const r = await fetch('api/groups.php');
    if (!r.ok) throw 0;
    const groups = await r.json();
    if (!groups.length) throw 0;
    ALL_GROUPS = groups;
  } catch (e) {
    demoMode = true;
    ALL_GROUPS = DEMO_GROUPS;
  }
  renderCourseGroups();
}

async function load() {
  renderCourseGroups();
  if (!gSel.value) {
    rows.innerHTML = '<tr class="table__row"><td class="table__cell" colspan="5">\u0414\u043b\u044f \u044d\u0442\u043e\u0433\u043e \u043a\u0443\u0440\u0441\u0430 \u0433\u0440\u0443\u043f\u043f\u044b \u043f\u043e\u043a\u0430 \u0442\u043e\u043b\u044c\u043a\u043e \u0432 PDF-\u043e\u0440\u0438\u0433\u0438\u043d\u0430\u043b\u0435 \u043f\u043e \u0441\u0441\u044b\u043b\u043a\u0435 \u0432\u044b\u0448\u0435.</td></tr>';
    info.textContent = '';
    return;
  }
  try {
    if (demoMode) throw 0;
    const r = await fetch('api/schedule.php?group_id=' + gSel.value + '&date=' + dateEl.value);
    if (!r.ok) throw 0;
    const d = await r.json();
    render(d.date, d.weekday, d.lessons, false);
  } catch (e) {
    demoMode = true;
    const dt = new Date(dateEl.value || '2026-09-21');
    let wd = dt.getDay();
    wd = wd === 0 ? 7 : wd;
    render(dateEl.value, wd, DEMO_LESSONS, true);
  }
}

function render(date, weekday, lessons, isDemo) {
  const days = {1:'\u041f\u043d',2:'\u0412\u0442',3:'\u0421\u0440',4:'\u0427\u0442',5:'\u041f\u0442',6:'\u0421\u0431',7:'\u0412\u0441'};
  const n = lessons.filter(l=>l.is_replacement).length;
  info.innerHTML = escapeHtml(date) + ' (' + escapeHtml(days[weekday]||'') + '), \u0437\u0430\u043c\u0435\u043d: ' + n +
    (isDemo ? ' · <b>\u0434\u0435\u043c\u043e-\u0440\u0435\u0436\u0438\u043c \u0431\u0435\u0437 \u0441\u0435\u0440\u0432\u0435\u0440\u0430</b>.' : '');
  // Все текстовые поля, пришедшие из API, экранируются перед вставкой в innerHTML.
  rows.innerHTML = lessons.length ? lessons.map((l,i) =>
    '<tr class="table__row' + (l.is_replacement?' table__row--replacement':'') + '"><td class="table__cell">' + escapeHtml(l.lesson_num) + '</td><td class="table__cell table__cell--time">' + escapeHtml(bellTime(l.lesson_num)) + '</td><td class="table__cell">' + escapeHtml(l.subject) + '</td><td class="table__cell">' + escapeHtml(l.room) + '</td><td class="table__cell">' + (l.is_replacement?'\u0437\u0430\u043c\u0435\u043d\u0430':'') + '</td></tr>'
  ).join('') : '<tr class="table__row"><td class="table__cell" colspan="5">\u041f\u0430\u0440 \u043d\u0435\u0442</td></tr>';
}

cSel.onchange = load;
document.getElementById('show').onclick = load;
loadGroups().then(load);
