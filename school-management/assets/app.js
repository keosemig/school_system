const $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const today = () => new Date().toISOString().slice(0, 10);

// Resource definitions: [column, label, type]; type "ref:x" = pick from list x, "sel:A,B" = fixed options
const E = {
  students:   {title:'Students',   one:'student',   f:[['name','Name','text'],['roll_no','Roll no.','text'],['class_id','Class','ref:classes'],['gender','Gender','sel:Male,Female,Other'],['phone','Phone','text'],['email','Email','email']]},
  teachers:   {title:'Teachers',   one:'teacher',   f:[['name','Name','text'],['subject','Subject','text'],['phone','Phone','text'],['email','Email','email']]},
  classes:    {title:'Classes',    one:'class',     f:[['name','Class','text'],['section','Section','text'],['teacher_id','Class teacher','ref:teachers']]},
  attendance: {title:'Attendance', one:'attendance record', f:[['student_id','Student','ref:students'],['date','Date','date'],['status','Status','sel:Present,Absent,Late']]},
  grades:     {title:'Grades',     one:'grade',     f:[['student_id','Student','ref:students'],['subject','Subject','text'],['exam','Exam','text'],['marks','Marks','number'],['max_marks','Out of','number']]},
};
let D = {}, view = 'dashboard';

async function api(action, body = {}, ent = '') {
  const r = await fetch(`api.php?action=${action}${ent ? '&e=' + ent : ''}`, {
    method: 'POST', headers: {'Content-Type': 'application/json', 'X-Requested-With': 'fetch'}, body: JSON.stringify(body)
  });
  const j = await r.json();
  if (r.status === 401 && action !== 'login') showLogin();
  if (!r.ok) throw new Error(j.error || 'Something went wrong');
  return j;
}
function toast(m) { const t = $('#toast'); t.textContent = m; t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 2200); }

function label(ent, id) {
  const r = (D[ent] || []).find(x => x.id == id);
  if (!r) return '';
  return ent === 'classes' ? `${r.name} ${r.section || ''}`.trim() : r.name;
}
function cell(ent, [c,, t], row) {
  const v = row[c];
  if (t.startsWith('ref:')) return esc(label(t.slice(4), v));
  if (c === 'status') return `<span class="tag ${esc(v)}">${esc(v)}</span>`;
  return esc(v);
}

async function loadAll() { for (const k of Object.keys(E)) D[k] = await api('list', {}, k); }

function nav() {
  const items = [['dashboard', 'Dashboard'], ...Object.entries(E).map(([k, v]) => [k, v.title])];
  $('#nav').innerHTML = items.map(([k, t]) => `<button data-v="${k}" class="${k === view ? 'on' : ''}">${t}</button>`).join('');
}

function render() {
  nav();
  const isDash = view === 'dashboard';
  $('#title').textContent = isDash ? 'Dashboard' : E[view].title;
  $('#addBtn').hidden = $('#search').hidden = isDash;
  if (isDash) {
    const present = D.attendance.filter(a => a.date === today() && a.status === 'Present').length;
    $('#view').innerHTML = `<div class="stats">
      <div class="stat"><b>${D.students.length}</b><span>Students</span></div>
      <div class="stat"><b>${D.teachers.length}</b><span>Teachers</span></div>
      <div class="stat"><b>${D.classes.length}</b><span>Classes</span></div>
      <div class="stat"><b>${present}</b><span>Present today</span></div></div>`;
    return;
  }
  const q = $('#search').value.toLowerCase(), e = E[view];
  const rows = D[view].filter(r => e.f.map(f => cell(view, f, r)).join(' ').toLowerCase().includes(q));
  if (!rows.length) {
    $('#view').innerHTML = `<div class="table-wrap"><p class="empty">${q ? 'No matches.' : `No ${e.title.toLowerCase()} yet. Select Add to create the first ${e.one}.`}</p></div>`;
    return;
  }
  $('#view').innerHTML = `<div class="table-wrap"><table><thead><tr>${e.f.map(f => `<th>${f[1]}</th>`).join('')}<th></th></tr></thead><tbody>` +
    rows.map(r => `<tr>${e.f.map(f => `<td>${cell(view, f, r)}</td>`).join('')}<td class="act">
      <button class="btn sm" data-edit="${r.id}">Edit</button><button class="btn sm del" data-del="${r.id}">Delete</button></td></tr>`).join('') +
    '</tbody></table></div>';
}

function input([c, l, t], v) {
  if (t.startsWith('ref:')) {
    const k = t.slice(4);
    return `<label>${l}<select name="${c}"><option value="">None</option>${D[k].map(o => `<option value="${o.id}" ${o.id == v ? 'selected' : ''}>${esc(label(k, o.id))}</option>`).join('')}</select></label>`;
  }
  if (t.startsWith('sel:')) return `<label>${l}<select name="${c}">${t.slice(4).split(',').map(o => `<option ${o === v ? 'selected' : ''}>${o}</option>`).join('')}</select></label>`;
  return `<label>${l}<input name="${c}" type="${t}" ${t === 'number' ? 'step="0.01" min="0"' : ''} value="${esc(v)}" ${c === 'name' || t === 'date' ? 'required' : ''}></label>`;
}

function openForm(row = {}) {
  const e = E[view], def = {date: today(), max_marks: 100, status: 'Present'};
  $('#dlgForm').innerHTML = `<h3>${row.id ? 'Edit' : 'Add'} ${e.one}</h3>` +
    e.f.map(f => input(f, row[f[0]] ?? def[f[0]] ?? '')).join('') +
    `<p class="err" id="formErr" role="alert"></p><div class="row-btn"><button type="button" class="btn" id="cancel">Cancel</button><button class="btn primary" value="ok">Save ${e.one}</button></div>`;
  $('#cancel').onclick = () => $('#dlg').close();
  $('#dlgForm').onsubmit = async ev => {
    ev.preventDefault();
    const data = Object.fromEntries(new FormData(ev.target));
    if (row.id) data.id = row.id;
    try { await api('save', data, view); $('#dlg').close(); await loadAll(); render(); toast('Saved'); }
    catch (x) { $('#formErr').textContent = x.message; }
  };
  $('#dlg').showModal();
}

function openPassword() {
  $('#dlgForm').innerHTML = `<h3>Change password</h3>
    <label>Current password<input name="old" type="password" required autocomplete="current-password"></label>
    <label>New password (8+ characters)<input name="new" type="password" minlength="8" required autocomplete="new-password"></label>
    <p class="err" id="formErr" role="alert"></p><div class="row-btn"><button type="button" class="btn" id="cancel">Cancel</button><button class="btn primary">Update password</button></div>`;
  $('#cancel').onclick = () => $('#dlg').close();
  $('#dlgForm').onsubmit = async ev => {
    ev.preventDefault();
    try { await api('password', Object.fromEntries(new FormData(ev.target))); $('#dlg').close(); toast('Password updated'); }
    catch (x) { $('#formErr').textContent = x.message; }
  };
  $('#dlg').showModal();
}

function showLogin() { $('#app').hidden = true; $('#login').hidden = false; }
async function showApp() { await loadAll(); $('#login').hidden = true; $('#app').hidden = false; view = 'dashboard'; render(); }

$('#nav').onclick = e => { const b = e.target.closest('button'); if (b) { view = b.dataset.v; $('#search').value = ''; render(); } };
$('#addBtn').onclick = () => openForm();
$('#search').oninput = render;
$('#pwBtn').onclick = openPassword;
$('#logoutBtn').onclick = async () => { await api('logout'); showLogin(); };
$('#view').onclick = async e => {
  const ed = e.target.closest('[data-edit]'), dl = e.target.closest('[data-del]');
  if (ed) openForm(D[view].find(r => r.id == ed.dataset.edit));
  if (dl && confirm(`Delete this ${E[view].one}? This cannot be undone.`)) {
    try { await api('delete', {id: dl.dataset.del}, view); await loadAll(); render(); toast('Deleted'); } catch (x) { toast(x.message); }
  }
};
$('#loginForm').onsubmit = async e => {
  e.preventDefault();
  try { await api('login', Object.fromEntries(new FormData(e.target))); $('#loginErr').textContent = ''; e.target.reset(); await showApp(); }
  catch (x) { $('#loginErr').textContent = x.message; }
};
api('me').then(r => r.auth ? showApp() : showLogin()).catch(showLogin);
