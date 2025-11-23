<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<title>Like4Like Panel — Threads Style</title>

<style>
  /* ===== THREADS SOFT UI ===== */
  body {
    font-family: "Inter", Arial, sans-serif;
    background: #f3f3f3;
    margin: 0;
    padding: 20px;
    color: #111;
  }

  h2, h3 {
    font-weight: 700;
    letter-spacing: -0.3px;
  }

  .box {
    background: #ffffff;
    padding: 20px;
    margin-bottom: 22px;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
  }

  label {
    font-weight: 600;
    margin-bottom: 5px;
    display: block;
  }

  input, select {
    width: 100%;
    padding: 13px;
    font-size: 15px;
    border: 1px solid #ddd;
    border-radius: 14px;
    margin-top: 6px;
    background: #fafafa;
    transition: all 0.2s;
  }

  input:focus, select:focus {
    border-color: #000;
    outline: none;
    background: #fff;
  }

  button {
    background: #111;
    color: white;
    padding: 13px;
    width: 100%;
    border: none;
    border-radius: 14px;
    margin-top: 12px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
  }

  button:hover {
    background: #333;
  }

  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 12px;
    font-size: 14px;
  }

  th, td {
    padding: 10px;
    border-bottom: 1px solid #eaeaea;
  }

  th {
    text-align: left;
    font-weight: 700;
    background: #fafafa;
  }

  .success { color:#0B8A00; font-weight:700; }
  .error { color:#D00000; font-weight:700; }

  .status-completed { color:#0B8A00; font-weight:700; }
  .status-processing { color:#E67E00; font-weight:700; }
  .status-failed { color:#D00000; font-weight:700; }
  .status-unknown { color:#666; font-weight:700; }
</style>

</head>
<body>

<h2>Like4Like Panel — Threads UI</h2>

<script>
// ===========================
const API_KEY = "1353d4e5f47f629f77277e500a";
const API_URL = atob("aHR0cHM6Ly93d3cubGlrZTRsaWtlLm9yZy9hcGkvdjEv");

const serviceNames = {
  1:"Facebook Likes", 2:"Facebook Comments", 3:"Facebook Shares", 4:"Facebook Page Follow",
  8:"Instagram Followers", 9:"Instagram Likes",
  10:"Myspace Connections", 11:"Pinterest Followers", 12:"Pinterest Saves",
  14:"Soundcloud Followers", 15:"Soundcloud Listening",
  16:"Soundcloud Likes", 17:"Soundcloud Reposts",
  18:"Twitter Followers", 19:"Twitter Likes", 20:"Twitter Retweets",
  21:"VKontakte Followers", 22:"VKontakte Joins",
  23:"YouTube Likes", 27:"Flickr Favorites", 28:"AskFm Likes",
  29:"Odnoklassniki Joins", 30:"Vimeo Likes",
  31:"Twitch Followers", 32:"Reverbnation Fans",
  33:"TikTok Followers", 34:"TikTok Likes"
};

// ===========================
async function callAPI(data) {
  data.set("key", API_KEY);
  try {
    let res = await fetch(API_URL, { method:"POST", body:data });
    let txt = await res.text();
    try { return JSON.parse(txt); } catch { return { raw:txt }; }
  } catch (err) { return { error:String(err) }; }
}

function normalizeStatus(st) {
  if (!st) return "-";
  if (String(st).toLowerCase() === "partial") return "processing";
  return st;
}

function getStatusClass(st) {
  if (!st) return "status-unknown";
  let s = st.toLowerCase();
  if (s === "completed") return "status-completed";
  if (s === "processing") return "status-processing";
  if (s.includes("fail") || s.includes("cancel")) return "status-failed";
  return "status-unknown";
}

// ===========================
async function loadBalance() {
  let d = new FormData();
  d.set("action","balance");
  let r = await callAPI(d);

  document.getElementById("balanceBox").innerHTML = `
    <h3>Credit</h3>
    ${r.free_credits ?? "-"}
  `;
}

// ===========================
function getHistory() {
  return JSON.parse(localStorage.getItem("order_history") || "[]");
}
function saveHistoryToStorage(arr) {
  localStorage.setItem("order_history", JSON.stringify(arr));
}

function addHistory(orderID, service, link) {
  let arr = getHistory();
  arr.unshift({
    order_id: orderID,
    time: new Date().toLocaleString(),
    service: serviceNames[service] ?? service,
    link: link,
    status: "processing",
    remain: "-"
  });
  saveHistoryToStorage(arr);
  renderHistory();
}

function updateHistory(orderID, status, remain) {
  let arr = getHistory();
  let upd = arr.map(x => {
    if (String(x.order_id) === String(orderID)) {
      x.status = normalizeStatus(status);
      x.remain = remain ?? x.remain;
    }
    return x;
  });
  saveHistoryToStorage(upd);
  renderHistory();
}

// ===========================
function renderHistory() {
  let list = getHistory();
  let box = document.getElementById("historyBox");

  if (list.length === 0) {
    box.innerHTML = "<small>Belum ada riwayat order.</small>";
    return;
  }

  let html = `
    <h3>Riwayat Order</h3>
    <table>
      <tr>
        <th>Order ID</th>
        <th>Waktu</th>
        <th>Service</th>
        <th>Link</th>
        <th>Status</th>
        <th>Remain</th>
      </tr>
  `;

  list.forEach(it => {
    let cls = getStatusClass(it.status);
    html += `
      <tr>
        <td>${it.order_id}</td>
        <td>${it.time}</td>
        <td>${it.service}</td>
        <td><a href="${it.link}" target="_blank">${it.link}</a></td>
        <td><span class="${cls}">${it.status}</span></td>
        <td>${it.remain}</td>
      </tr>
    `;
  });

  html += "</table>";
  box.innerHTML = html;
}

// ===========================
async function updateLastStatus() {
  let lastOrder = localStorage.getItem("order_id");
  let lastService = localStorage.getItem("service_id");

  if (!lastOrder || !lastService) return;

  let d = new FormData();
  d.set("action","status");
  d.set("order", lastOrder);
  d.set("service", lastService);

  let r = await callAPI(d);

  let status = normalizeStatus(r.status);
  let remain = r.remains ?? "-";

  updateHistory(lastOrder, status, remain);
}

// ===========================
async function addOrderSubmit(e) {
  e.preventDefault();

  let form = document.getElementById("addOrderForm");
  let service = form.service.value;
  let link = form.link.value;

  let d = new FormData();
  d.set("action","add");
  d.set("service", service);
  d.set("link", link);
  d.set("quantity", form.quantity.value);
  d.set("cpc", form.cpc.value);

  let r = await callAPI(d);

  // ERROR
  if (r.error) {
    document.getElementById("result").innerHTML = `
      <div class="box"><span class="error">Error</span>: ${r.error}</div>
    `;
    return;
  }

  // SUCCESS
  if (r.order) {
    localStorage.setItem("order_id", r.order);
    localStorage.setItem("service_id", service);
    localStorage.setItem("last_link", link);

    addHistory(r.order, service, link);
  }

  document.getElementById("result").innerHTML = `
    <div class="box">
      <span class="success">Order Berhasil</span><br><br>
      <b>Order ID:</b> ${r.order}<br>
      <b>Service:</b> ${serviceNames[service]}<br>
      <b>Link:</b> ${link}
    </div>
  `;

  // RESET input form
  form.link.value = "";
  form.quantity.value = "";
  form.cpc.value = "";

  updateLastStatus();
}

// ===========================
window.onload = () => {

  let sel = document.getElementById("service");
  for (let id in serviceNames) {
    sel.innerHTML += `<option value="${id}">${serviceNames[id]}</option>`;
  }

  loadBalance();
  renderHistory();
  updateLastStatus();
};
</script>

<!-- BALANCE -->
<div class="box" id="balanceBox">Loading...</div>

<!-- HISTORY -->
<div class="box" id="historyBox">Loading...</div>

<!-- ADD ORDER -->
<div class="box">
  <h3>Add Order</h3>
  <form id="addOrderForm">

    <label>Service</label>
    <select id="service" name="service" required></select>

    <label>Link</label>
    <input type="text" id="link" name="link" placeholder="" required>

    <label>Quantity</label>
    <input type="number" name="quantity" required>

    <label>CPC</label>
    <input type="number" name="cpc" required>

    <button type="submit">Submit Order</button>
  </form>
</div>

<div id="result"></div>

<script>
document.getElementById("addOrderForm").addEventListener("submit", addOrderSubmit);
</script>

</body>
</html>


