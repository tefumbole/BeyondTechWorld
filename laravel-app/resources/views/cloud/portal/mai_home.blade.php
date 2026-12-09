<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Whats MAI</title>
    <link rel="manifest" href="{{ route('whatsapp.mai.manifest') }}">
    <style>
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            background: #071428;
            color: #f4efe4;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        a { color: inherit; text-decoration: none; }
        .wrap { width: min(1120px, calc(100% - 32px)); margin: 0 auto; }
        header {
            position: sticky; top: 0; z-index: 5;
            background: rgba(7, 20, 40, .92);
            border-bottom: 1px solid rgba(226, 182, 87, .18);
            backdrop-filter: blur(10px);
        }
        .bar { display: flex; align-items: center; gap: 18px; min-height: 72px; }
        .brand { display: inline-flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: -.03em; }
        nav { display: flex; gap: 18px; margin-left: 12px; color: #d9deea; font-size: 14px; }
        nav a:hover { color: #e2b657; }
        .bar-actions { margin-left: auto; display: flex; align-items: center; gap: 10px; }
        .ghost, .gold, .white {
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 999px; padding: 10px 16px; font-weight: 800; border: 0; cursor: pointer;
        }
        .ghost { background: transparent; color: #f4efe4; }
        .gold { background: #c9943a; color: #1a1204; }
        .white { background: #f7f1e4; color: #1a1204; }
        .hero { padding: 88px 0 36px; text-align: center; }
        .hero h1 { margin: 0; font-size: clamp(40px, 6vw, 68px); letter-spacing: -.045em; line-height: .98; }
        .hero h1 span { display: block; color: #e2b657; }
        .hero p { max-width: 640px; margin: 18px auto 0; color: #c5cddd; line-height: 1.55; }
        .hero-actions { display: flex; justify-content: center; gap: 12px; margin-top: 28px; flex-wrap: wrap; }
        .pills { display: flex; justify-content: center; gap: 14px; margin-top: 22px; color: #d7deea; font-size: 13px; flex-wrap: wrap; }
        section { padding: 64px 0; }
        .kicker { color: #e2b657; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; font-weight: 800; }
        h2 { margin: 8px 0 0; font-size: clamp(32px, 4vw, 48px); letter-spacing: -.04em; }
        h2 span { color: #e2b657; }
        .lead { color: #c5cddd; max-width: 640px; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 28px; }
        .card {
            background: #102445;
            border: 1px solid rgba(226, 182, 87, .18);
            border-radius: 18px;
            padding: 18px;
        }
        .card strong { display: block; margin-bottom: 6px; }
        .card p { margin: 0; color: #c5cddd; line-height: 1.45; font-size: 14px; }
        .steps { display: grid; gap: 18px; margin-top: 28px; max-width: 720px; }
        .step { display: grid; grid-template-columns: 52px 1fr; gap: 14px; align-items: start; }
        .num {
            width: 52px; height: 52px; border-radius: 50%;
            display: grid; place-items: center; font-weight: 800;
            border: 1px solid #e2b657; color: #e2b657; background: #0c1c36;
        }
        .switch { display: flex; justify-content: center; gap: 8px; margin: 22px 0; }
        .switch button { background: #102445; color: #f4efe4; border: 1px solid rgba(226, 182, 87, .25); border-radius: 999px; padding: 8px 16px; font-weight: 800; cursor: pointer; }
        .switch button.is-on { background: #c9943a; color: #1a1204; border-color: #c9943a; }
        .plans { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
        .plan { position: relative; display: flex; flex-direction: column; min-height: 100%; }
        .plan.is-pop { border-color: #e2b657; }
        .badge {
            position: absolute; top: -12px; left: 50%; transform: translateX(-50%);
            background: #071428; color: #e2b657; border: 1px solid #e2b657;
            border-radius: 999px; padding: 3px 10px; font-size: 11px; font-weight: 800;
        }
        .price { font-size: 36px; letter-spacing: -.04em; margin: 8px 0 0; }
        .price small { font-size: 14px; color: #c5cddd; }
        .was { color: #8d97ab; text-decoration: line-through; margin-left: 6px; font-size: 14px; }
        .plan ul { padding-left: 18px; color: #d7deea; font-size: 14px; line-height: 1.7; }
        .plan .gold { margin-top: auto; }
        .per { color: #e2b657; font-size: 13px; }
        details { background: #102445; border-radius: 14px; padding: 14px 16px; margin-top: 10px; }
        summary { cursor: pointer; font-weight: 700; }
        details p { color: #c5cddd; margin: 10px 0 0; }
        footer { padding: 28px 0 48px; text-align: center; color: #9aa6bd; }
        @media (max-width: 900px) {
            nav { display: none; }
            .grid, .plans { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header>
    <div class="wrap bar">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('branding/mbole-ai.png') }}" alt="" width="28" height="32">
            Whats MAI
        </a>
        <nav>
            <a href="#features">Features</a>
            <a href="#how">How it works</a>
            <a href="#pricing">Pricing</a>
            <a href="#questions">Questions</a>
            <a href="{{ route('whatsapp.mai.docs') }}">Developers</a>
        </nav>
        <div class="bar-actions">
            <a class="ghost" href="{{ route('whatsapp.mai.open') }}">Log in</a>
            <a class="gold" href="{{ route('whatsapp.mai.open', ['signup' => 1]) }}">Start free trial</a>
        </div>
    </div>
</header>

<main>
    <div class="wrap hero">
        <h1>WhatsApp for your business<span>in one place</span></h1>
        <p>Link your own number. Chat, announce, write letters, sell, quote, and take payment from the same Mai account.</p>
        <div class="hero-actions">
            <a class="white" href="{{ route('whatsapp.mai.open', ['signup' => 1]) }}">Start your free trial</a>
            <a class="ghost" href="#how">See how it works</a>
        </div>
        <div class="pills">
            <span>Your own WhatsApp</span>
            <span>No per-message fee</span>
            <span>Cancel any time</span>
        </div>
    </div>

    <section id="features">
        <div class="wrap">
            <div class="kicker">Features</div>
            <h2>Everything Mai runs <span>for you</span></h2>
            <div class="grid">
                <article class="card"><strong>WhatsApp MAI</strong><p>Your chats, on your number, with a reply box that sends at once.</p></article>
                <article class="card"><strong>Announcements</strong><p>Write once and deliver to a person or a group, using the name saved on your phone.</p></article>
                <article class="card"><strong>Schedule</strong><p>Choose the day and time for a message or a status, including more than one.</p></article>
                <article class="card"><strong>Letters</strong><p>Prepare a letter, sign it, and send it when it is ready.</p></article>
                <article class="card"><strong>Sales</strong><p>Record a sale, see what is still due, and keep the receipt with the customer.</p></article>
                <article class="card"><strong>Quotations</strong><p>Send a quote for signature and keep the accepted copy.</p></article>
                <article class="card"><strong>Products</strong><p>Keep the items you sell, with price and stock, ready for the counter.</p></article>
                <article class="card"><strong>Expenses</strong><p>Note what went out, so the day has a record of both sides.</p></article>
                <article class="card"><strong>POS</strong><p>Take an order at the counter and close it with the amount paid.</p></article>
            </div>
        </div>
    </section>

    <section id="how">
        <div class="wrap">
            <div class="kicker">How it works</div>
            <h2>Three steps, <span>then you are live</span></h2>
            <p class="lead">A phone number is the account. Linking uses the code or the QR from your own WhatsApp.</p>
            <div class="steps">
                <div class="step"><div class="num">1</div><div><strong>Create your account</strong><p class="lead">Enter your WhatsApp number and confirm the code we send there.</p></div></div>
                <div class="step"><div class="num">2</div><div><strong>Link your WhatsApp</strong><p class="lead">Scan the QR or use the linking code. The business line stays separate.</p></div></div>
                <div class="step"><div class="num">3</div><div><strong>Sell, write, and announce</strong><p class="lead">Open chats, letters, sales, quotations, products, expenses, and the counter from the same sign-in.</p></div></div>
            </div>
            <p style="margin-top:28px"><a class="white" href="{{ route('whatsapp.mai.open', ['signup' => 1]) }}">Start your free trial</a></p>
        </div>
    </section>

    <section id="pricing">
        <div class="wrap">
            <div class="kicker">Pricing</div>
            <h2>Simple prices <span>in CFA</span></h2>
            <p class="lead">Forty percent under the usual dollar plans, shown in CFA. A linked WhatsApp number is one session.</p>
            <div class="switch">
                <button type="button" id="bill-month" class="is-on">Monthly</button>
                <button type="button" id="bill-year">Yearly</button>
            </div>
            <div class="plans" id="plans">
                <article class="plan card" data-month="2,150" data-year="1,828" data-bill-m="Billed monthly" data-bill-y="Billed 21,936 yearly" data-per-m="2,150 CFA per number" data-per-y="1,828 CFA per number">
                    <strong class="plan-name">Basic</strong>
                    <div class="price"><span class="amount">2,150</span> <small>CFA /mo</small></div>
                    <p class="bill">Billed monthly</p>
                    <p>For one WhatsApp number.</p>
                    <ul>
                        <li>1 linked number</li>
                        <li>Chats, letters, and announcements</li>
                        <li>Sales, quotations, products, expenses, and POS</li>
                    </ul>
                    <p class="per">2,150 CFA per number</p>
                    <a class="gold" href="{{ route('whatsapp.mai.open', ['signup' => 1]) }}">Choose Basic</a>
                </article>
                <article class="plan card is-pop" data-month="5,400" data-year="4,590" data-bill-m="Billed monthly" data-bill-y="Billed 55,080 yearly" data-per-m="1,800 CFA per number" data-per-y="1,530 CFA per number">
                    <span class="badge">Most popular</span>
                    <strong class="plan-name">Pro</strong>
                    <div class="price"><span class="amount">5,400</span> <small>CFA /mo</small> <span class="was" hidden>5,400</span></div>
                    <p class="bill">Billed monthly</p>
                    <p>For a shop that uses up to three numbers.</p>
                    <ul>
                        <li>3 linked numbers</li>
                        <li>Chats, letters, and announcements</li>
                        <li>Sales, quotations, products, expenses, and POS</li>
                    </ul>
                    <p class="per">1,800 CFA per number</p>
                    <a class="gold" href="{{ route('whatsapp.mai.open', ['signup' => 1]) }}">Choose Pro</a>
                </article>
                <article class="plan card" data-month="10,800" data-year="9,180" data-bill-m="Billed monthly" data-bill-y="Billed 110,160 yearly" data-per-m="1,800 CFA per number" data-per-y="1,530 CFA per number">
                    <strong class="plan-name">Plus</strong>
                    <div class="price"><span class="amount">10,800</span> <small>CFA /mo</small></div>
                    <p class="bill">Billed monthly</p>
                    <p>For a team with up to six numbers.</p>
                    <ul>
                        <li>6 linked numbers</li>
                        <li>Chats, letters, and announcements</li>
                        <li>Sales, quotations, products, expenses, and POS</li>
                    </ul>
                    <p class="per">1,800 CFA per number</p>
                    <a class="gold" href="{{ route('whatsapp.mai.open', ['signup' => 1]) }}">Choose Plus</a>
                </article>
                <article class="plan card" data-month="16,200" data-year="13,770" data-bill-m="Billed monthly" data-bill-y="Billed 165,240 yearly" data-per-m="1,620 CFA per number" data-per-y="1,377 CFA per number">
                    <strong class="plan-name">Business</strong>
                    <div class="price"><span class="amount">16,200</span> <small>CFA /mo</small></div>
                    <p class="bill">Billed monthly</p>
                    <p>For up to ten numbers.</p>
                    <ul>
                        <li>10 linked numbers</li>
                        <li>Chats, letters, and announcements</li>
                        <li>Sales, quotations, products, expenses, and POS</li>
                    </ul>
                    <p class="per">1,620 CFA per number</p>
                    <a class="gold" href="{{ route('whatsapp.mai.open', ['signup' => 1]) }}">Choose Business</a>
                </article>
            </div>
        </div>
    </section>

    <section id="questions">
        <div class="wrap">
            <div class="kicker">Questions</div>
            <h2>Before you <span>link a phone</span></h2>
            <details open>
                <summary>How do I link my first WhatsApp?</summary>
                <p>Create the account with your phone number, then open Link and scan the QR or use the code. The number you type is the one that connects.</p>
            </details>
            <details>
                <summary>Can I connect more than one number?</summary>
                <p>Yes. Each linked WhatsApp number is one session. Basic includes one, Pro three, Plus six, and Business ten.</p>
            </details>
            <details>
                <summary>What happens if I log out of WhatsApp on my phone?</summary>
                <p>The Mai link stops until you link that phone again. Chats already saved in Mai stay there.</p>
            </details>
            <details>
                <summary>Is it safe to link my WhatsApp?</summary>
                <p>You link your own phone. Mai does not replace the business line, and signing out of Mai does not hand your chats to another account.</p>
            </details>
            <details>
                <summary>How do I pay?</summary>
                <p>After the trial you choose a period and pay in CFA. The prices on this page are the monthly and yearly plans.</p>
            </details>
            <details>
                <summary>What if the WhatsApp session disconnects?</summary>
                <p>Open Link again and scan a new code. You do not create a second account for the same number.</p>
            </details>
        </div>
    </section>
</main>
<footer>
    <div class="wrap">Whats MAI · prices in CFA · <a href="{{ route('whatsapp.mai.docs') }}">Wasender guide</a></div>
</footer>
<script>
(function () {
    var month = document.getElementById('bill-month');
    var year = document.getElementById('bill-year');
    function show(yearly) {
        month.className = yearly ? '' : 'is-on';
        year.className = yearly ? 'is-on' : '';
        var cards = document.querySelectorAll('.plan');
        for (var i = 0; i < cards.length; i++) {
            var card = cards[i];
            card.querySelector('.amount').textContent = card.getAttribute(yearly ? 'data-year' : 'data-month');
            card.querySelector('.bill').textContent = card.getAttribute(yearly ? 'data-bill-y' : 'data-bill-m');
            card.querySelector('.per').textContent = card.getAttribute(yearly ? 'data-per-y' : 'data-per-m');
            var was = card.querySelector('.was');
            if (was) was.hidden = !yearly;
        }
    }
    month.onclick = function () { show(false); };
    year.onclick = function () { show(true); };
})();
</script>
@include('partials.christmas_santa')
</body>
</html>
