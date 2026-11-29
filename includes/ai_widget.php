<!-- CampusFind Floating AI Chatbot Widget -->
<style>
    #cf-ai-btn { position:fixed; bottom:24px; right:24px; z-index:9999; background:#0d9488; color:#fff; border:none; border-radius:999px; padding:12px 18px; font-weight:600; cursor:pointer; box-shadow:0 6px 20px rgba(0,0,0,.2); }
    #cf-ai-box { display:none; position:fixed; bottom:80px; right:24px; width:340px; max-width:92vw; background:#fff; border-radius:14px; box-shadow:0 12px 32px rgba(0,0,0,.22); z-index:9999; overflow:hidden; font-family:inherit; }
    #cf-ai-head { background:#0d9488; color:#fff; padding:12px 14px; display:flex; justify-content:space-between; align-items:center; font-weight:600; }
    #cf-ai-msgs { height:280px; overflow-y:auto; padding:12px; background:#f8fafc; font-size:14px; }
    .cf-ai-m { margin-bottom:10px; padding:8px 11px; border-radius:10px; max-width:85%; line-height:1.4; word-wrap:break-word; }
    .cf-ai-u { background:#0d9488; color:#fff; margin-left:auto; }
    .cf-ai-b { background:#fff; color:#111827; border:1px solid #e5e7eb; }
    .cf-ai-b a { color:#0d9488; font-weight:600; text-decoration:underline; }
    #cf-ai-form { display:flex; border-top:1px solid #e5e7eb; }
    #cf-ai-input { flex:1; border:none; padding:10px 12px; outline:none; font-size:14px; }
    #cf-ai-send { background:#0d9488; color:#fff; border:none; padding:0 16px; cursor:pointer; font-weight:600; }
</style>

<button id="cf-ai-btn" type="button">✨ Ask CampusFind AI</button>

<div id="cf-ai-box">
    <div id="cf-ai-head">
        <span>CampusFind AI Assistant</span>
        <button type="button" id="cf-ai-close" style="background:none;border:none;color:#fff;font-size:18px;cursor:pointer;">&times;</button>
    </div>
    <div id="cf-ai-msgs">
        <div class="cf-ai-m cf-ai-b">Hi! Ask me in Bangla or English about any lost or found item on campus.</div>
    </div>
    <form id="cf-ai-form">
        <input id="cf-ai-input" type="text" placeholder="e.g. Black calculator found?" autocomplete="off" required>
        <button id="cf-ai-send" type="submit">Send</button>
    </form>
</div>

<script>
(function() {
    const btn = document.getElementById("cf-ai-btn");
    const box = document.getElementById("cf-ai-box");
    const closeBtn = document.getElementById("cf-ai-close");
    const form = document.getElementById("cf-ai-form");
    const input = document.getElementById("cf-ai-input");
    const msgs = document.getElementById("cf-ai-msgs");

    btn.onclick = () => { box.style.display = box.style.display === "block" ? "none" : "block"; };
    closeBtn.onclick = () => { box.style.display = "none"; };

    // Escape HTML and turn item_details.php / report.php links into clickable anchors
    function formatReply(text) {
        const safe = text.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");
        return safe
            .replace(/(item_details\.php\?id=\d+)/g, '<a href="$1">View Item</a>')
            .replace(/\b(report\.php)\b/g, '<a href="$1">Report Item</a>')
            .replace(/\n/g, "<br>");
    }

    function addMsg(html, cls) {
        const div = document.createElement("div");
        div.className = "cf-ai-m " + cls;
        div.innerHTML = html;
        msgs.appendChild(div);
        msgs.scrollTop = msgs.scrollHeight;
        return div;
    }

    form.onsubmit = async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;

        addMsg(text.replace(/</g,"&lt;"), "cf-ai-u");
        input.value = "";
        const loading = addMsg("Searching database...", "cf-ai-b");

        try {
            const res = await fetch("ai_chat.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ message: text })
            });
            const data = await res.json();
            loading.innerHTML = formatReply(data.reply || "No response.");
        } catch (err) {
            loading.textContent = "Connection error. Please try again.";
        }
    };
})();
</script>