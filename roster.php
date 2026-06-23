<?php
$v = max(filemtime('styles.css'), filemtime('others.css'), filemtime('scripts.js'));
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Salsa Verde soccer team lineup and roster">
    <title>Salsa Verde Roster</title>
    <link rel="stylesheet" href="styles.css?v=<?= $v ?>">
    <link rel="stylesheet" href="others.css?v=<?= $v ?>">
    <script src="scripts.js?v=<?= $v ?>"></script>
</head>
<body>
    <nav class="side-menu">
        <img src="images/salsa_verde_logo_tiny.webp" alt="Salsa Verde Soccer Team Logo" class="logo">
        <button type="button" class="nav-menu-toggle" onclick="toggleMenu()" aria-expanded="false" aria-controls="primary-navigation" aria-label="Open menu">
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
            <span class="nav-menu-toggle__bar" aria-hidden="true"></span>
        </button>
        <div class="menu-items" id="primary-navigation">
            <a href="index.php">Home</a>
            <a href="index.php#about">About</a>
            <a href="index.php#schedule">Schedule</a>
            <a href="gallery.html">Gallery</a>
            <a href="standings.html">Standings</a>
            <a href="roster.php">Roster</a>
            <a href="statistics.php">Statistics</a>
            <a href="contact.html">Resources</a>
        </div>
    </nav>
    <main>
        <section id="roster">
            <div class="section-header">
                <h1>OUR TEAM</h1>
            </div>

            <!-- Pitch -->
            <div class="lineup-container">
                <div class="lineup-header">
                    <span class="lineup-formation-badge" id="lineup-formation-badge">4-4-2</span>
                </div>
                <p class="lineup-note">Randomly assembled from player positions — changes every shuffle</p>
                <div class="lineup-controls">
                    <div class="lineup-controls__formation">
                        <label for="lineup-formation-select">Formation</label>
                        <select id="lineup-formation-select">
                            <option value="4-4-2">4-4-2</option>
                            <option value="4-3-3">4-3-3</option>
                            <option value="4-2-3-1">4-2-3-1</option>
                            <option value="5-3-2">5-3-2</option>
                        </select>
                    </div>
                    <button id="lineup-shuffle-btn" type="button">&#x21BA; New Lineup</button>
                </div>
                <div class="pitch" id="lineup-pitch" aria-label="Team formation on pitch">
                    <div class="pitch__center-line"></div>
                    <div class="pitch__center-circle"></div>
                    <div class="pitch__center-dot"></div>
                    <div class="pitch__penalty-area pitch__penalty-area--top"></div>
                    <div class="pitch__goal-area pitch__goal-area--top"></div>
                    <div class="pitch__penalty-area pitch__penalty-area--bottom"></div>
                    <div class="pitch__goal-area pitch__goal-area--bottom"></div>
                </div>
            </div>

            <!-- Roster list -->
            <div class="roster-list-container">
                <h2 class="roster-list-title">SQUAD</h2>
                <div class="roster-list" id="roster-list"></div>
            </div>
        </section>
    </main>

    <script>
    const FORMATIONS = {
        '4-4-2': [
            { pos: 'GK', x: 50, y: 84 },
            { pos: 'LB', x: 12, y: 65 },
            { pos: 'CB', x: 37, y: 65 },
            { pos: 'CB', x: 63, y: 65 },
            { pos: 'RB', x: 88, y: 65 },
            { pos: 'LM', x: 12, y: 41 },
            { pos: 'CM', x: 37, y: 41 },
            { pos: 'CM', x: 63, y: 41 },
            { pos: 'RM', x: 88, y: 41 },
            { pos: 'ST', x: 33, y: 16 },
            { pos: 'ST', x: 67, y: 16 },
        ],
        '4-3-3': [
            { pos: 'GK',  x: 50, y: 84 },
            { pos: 'LB',  x: 12, y: 65 },
            { pos: 'CB',  x: 37, y: 65 },
            { pos: 'CB',  x: 63, y: 65 },
            { pos: 'RB',  x: 88, y: 65 },
            { pos: 'CM',  x: 25, y: 43 },
            { pos: 'CM',  x: 50, y: 43 },
            { pos: 'CM',  x: 75, y: 43 },
            { pos: 'LW',  x: 14, y: 17 },
            { pos: 'ST',  x: 50, y: 14 },
            { pos: 'RW',  x: 86, y: 17 },
        ],
        '4-2-3-1': [
            { pos: 'GK',  x: 50, y: 88 },
            { pos: 'LB',  x: 12, y: 70 },
            { pos: 'CB',  x: 37, y: 70 },
            { pos: 'CB',  x: 63, y: 70 },
            { pos: 'RB',  x: 88, y: 70 },
            { pos: 'CDM', x: 38, y: 52 },
            { pos: 'CDM', x: 62, y: 52 },
            { pos: 'LW',  x: 14, y: 33 },
            { pos: 'CAM', x: 50, y: 33 },
            { pos: 'RW',  x: 86, y: 33 },
            { pos: 'ST',  x: 50, y: 14 },
        ],
        '5-3-2': [
            { pos: 'GK',  x: 50, y: 84 },
            { pos: 'LB',  x:  9, y: 65 },
            { pos: 'CB',  x: 28, y: 65 },
            { pos: 'CB',  x: 50, y: 65 },
            { pos: 'CB',  x: 72, y: 65 },
            { pos: 'RB',  x: 91, y: 65 },
            { pos: 'CM',  x: 25, y: 42 },
            { pos: 'CM',  x: 50, y: 42 },
            { pos: 'CM',  x: 75, y: 42 },
            { pos: 'ST',  x: 33, y: 16 },
            { pos: 'ST',  x: 67, y: 16 },
        ],
    };

    function getPlayerImage(playerName, rosterFiles) {
        const norm = playerName.toLowerCase().replace(/\s+/g, '_');
        const match = rosterFiles.find(f => {
            if (f.includes('.DS_Store')) return false;
            const base = f.replace(/^\d+/, '').replace(/\.webp$/i, '').toLowerCase();
            return base === norm;
        });
        return match ? 'roster/' + match : null;
    }

    document.addEventListener('DOMContentLoaded', async function () {
        try {
            const [lineupRes, filesRes] = await Promise.all([
                fetch('get_lineup.php'),
                fetch('list_roster_files.php'),
            ]);

            const lineupData = await lineupRes.json();
            const rosterFiles = await filesRes.json();
            const { formation: defaultFormation, players } = lineupData;

            // Set formation select to the admin's saved default
            const formationSelect = document.getElementById('lineup-formation-select');
            formationSelect.value = defaultFormation;

            // Build weighted pools once — these don't change on shuffle
            const WEIGHTS = [9, 3, 1];
            const posPool = {};
            players.forEach(p => {
                const positions = p.position
                    ? p.position.split(',').map(s => s.trim()).filter(Boolean)
                    : [];
                const gender = p.gender || 'M';
                positions.forEach((pos, idx) => {
                    if (!posPool[pos]) posPool[pos] = { M: [], F: [] };
                    posPool[pos][gender].push({
                        player: p,
                        weight: WEIGHTS[Math.min(idx, WEIGHTS.length - 1)],
                    });
                });
            });

            // Render the pitch for a given formation — safe to call multiple times
            function renderLineup(formation) {
                const pitch = document.getElementById('lineup-pitch');
                pitch.querySelectorAll('.pitch__player').forEach(el => el.remove());
                document.getElementById('lineup-formation-badge').textContent = formation;

                const slots = FORMATIONS[formation] || FORMATIONS['4-4-2'];
                const usedPlayerIds = new Set();

                // RM/LM players are eligible for RW/LW slots and vice versa
                const POS_ALIASES = {
                    'LW': ['LW', 'LM'], 'RW': ['RW', 'RM'],
                    'LM': ['LM', 'LW'], 'RM': ['RM', 'RW'],
                    'ST': ['ST', 'CF'],  'CF': ['CF', 'ST'],
                };

                function pick(pos, gender) {
                    const aliases = POS_ALIASES[pos] || [pos];
                    const seenIds = new Set();
                    const candidates = [];
                    for (const p of aliases) {
                        for (const c of (posPool[p]?.[gender] || [])) {
                            if (!usedPlayerIds.has(c.player.player_id) && !seenIds.has(c.player.player_id)) {
                                seenIds.add(c.player.player_id);
                                candidates.push(c);
                            }
                        }
                    }
                    if (!candidates.length) return null;
                    const total = candidates.reduce((sum, c) => sum + c.weight, 0);
                    let r = Math.random() * total;
                    for (const c of candidates) {
                        r -= c.weight;
                        if (r <= 0) return c.player;
                    }
                    return candidates[candidates.length - 1].player;
                }

                function hasAny(pos, gender) {
                    const aliases = POS_ALIASES[pos] || [pos];
                    return aliases.some(p => (posPool[p]?.[gender] || []).length > 0);
                }

                function renderSlot(slot, player) {
                    const wrap = document.createElement('div');
                    wrap.className = 'pitch__player' + (player ? '' : ' pitch__player--empty');
                    wrap.style.left = slot.x + '%';
                    wrap.style.top  = slot.y + '%';

                    const imgEl = document.createElement('img');
                    if (player) {
                        const src = getPlayerImage(player.player_name, rosterFiles);
                        imgEl.src = src || 'images/salsa_verde_logo_tiny.webp';
                        imgEl.alt = player.player_name;
                    } else {
                        imgEl.src = 'images/salsa_verde_logo_tiny.webp';
                        imgEl.alt = slot.pos + ' — no player assigned';
                    }
                    wrap.appendChild(imgEl);

                    const nameEl = document.createElement('span');
                    nameEl.className = 'pitch__player-name';
                    nameEl.textContent = player ? player.player_name.split(' ')[0] : '—';
                    wrap.appendChild(nameEl);

                    const badge = document.createElement('span');
                    badge.className = 'pitch__player-pos-badge';
                    badge.textContent = slot.pos;
                    wrap.appendChild(badge);

                    pitch.appendChild(wrap);
                }

                // GK — no gender constraint
                slots.filter(s => s.pos === 'GK').forEach(slot => {
                    const player = pick('GK', 'F') || pick('GK', 'M') || null;
                    if (player) usedPlayerIds.add(player.player_id);
                    renderSlot(slot, player);
                });

                // Field slots — target 5F + 5M
                // Process female-only / male-only positions first so they consume
                // the gender budget before the flexible shuffle runs.
                const fieldSlots = slots.filter(s => s.pos !== 'GK');
                const withIdx    = fieldSlots.map((slot, origIdx) => ({ slot, origIdx }));

                const forcedF  = withIdx.filter(s =>  hasAny(s.slot.pos, 'F') && !hasAny(s.slot.pos, 'M'));
                const forcedM  = withIdx.filter(s =>  hasAny(s.slot.pos, 'M') && !hasAny(s.slot.pos, 'F'));
                const flexible = withIdx
                    .filter(s => hasAny(s.slot.pos, 'F') && hasAny(s.slot.pos, 'M'))
                    .sort(() => Math.random() - 0.5);

                const slotOrder   = [...forcedF, ...forcedM, ...flexible];
                const assignments = new Array(fieldSlots.length).fill(null);
                let femaleNeeded = 5, maleNeeded = 5;

                slotOrder.forEach(({ slot, origIdx }, processIdx) => {
                    const slotsLeft = fieldSlots.length - processIdx;
                    let player = null;

                    if (femaleNeeded >= slotsLeft) {
                        player = pick(slot.pos, 'F') || pick(slot.pos, 'M') || null;
                    } else if (maleNeeded >= slotsLeft) {
                        player = pick(slot.pos, 'M') || pick(slot.pos, 'F') || null;
                    } else if (femaleNeeded > maleNeeded) {
                        player = pick(slot.pos, 'F') || pick(slot.pos, 'M') || null;
                    } else if (maleNeeded > femaleNeeded) {
                        player = pick(slot.pos, 'M') || pick(slot.pos, 'F') || null;
                    } else {
                        const preferF = Math.random() < 0.5;
                        player = preferF
                            ? (pick(slot.pos, 'F') || pick(slot.pos, 'M') || null)
                            : (pick(slot.pos, 'M') || pick(slot.pos, 'F') || null);
                    }

                    if (player) {
                        usedPlayerIds.add(player.player_id);
                        if ((player.gender || 'M') === 'F') femaleNeeded--;
                        else maleNeeded--;
                    }
                    assignments[origIdx] = player;
                });

                fieldSlots.forEach((slot, idx) => renderSlot(slot, assignments[idx]));
            }

            // Initial render using the admin's saved formation
            renderLineup(defaultFormation);

            // Shuffle button — re-run random selection, keep current formation
            document.getElementById('lineup-shuffle-btn').addEventListener('click', () => {
                renderLineup(formationSelect.value);
            });

            // Formation picker — change is local only, not saved to the server
            formationSelect.addEventListener('change', () => {
                renderLineup(formationSelect.value);
            });

            // Squad list — driven by roster PHOTOS so no one with a picture gets left out.
            // DB data (positions, gender) is merged in where available.
            const dbByName = {};
            players.forEach(p => { dbByName[p.player_name.toLowerCase()] = p; });

            const posOrder = ['GK', 'RB', 'CB', 'LB', 'CDM', 'CM', 'CAM', 'RM', 'LM', 'RW', 'LW', 'ST', 'CF', ''];

            const squadPlayers = rosterFiles
                .filter(f => !f.includes('.DS_Store') && f.replace(/\.webp$/i, '').toLowerCase() !== 'marisol')
                .map(f => {
                    const rawName = f.replace(/\.webp$/i, '').replace(/_/g, ' ');
                    const db = dbByName[rawName.toLowerCase()] || null;
                    return {
                        player_name: db ? db.player_name : rawName,
                        position:    db ? db.position : '',
                        imgFile:     f,
                    };
                })
                .sort((a, b) => {
                    const firstPos = p => p.position ? p.position.split(',')[0].trim() : '';
                    const ai = posOrder.indexOf(firstPos(a));
                    const bi = posOrder.indexOf(firstPos(b));
                    const an = ai === -1 ? posOrder.length - 1 : ai;
                    const bn = bi === -1 ? posOrder.length - 1 : bi;
                    if (an !== bn) return an - bn;
                    return a.player_name.localeCompare(b.player_name);
                });

            const listEl = document.getElementById('roster-list');
            squadPlayers.forEach(player => {
                const item = document.createElement('div');
                item.className = 'roster-list-item';

                const img = document.createElement('img');
                img.src = 'roster/' + player.imgFile;
                img.alt = player.player_name;
                img.className = 'roster-list-item__img';

                const info = document.createElement('div');
                info.className = 'roster-list-item__info';

                const nameSpan = document.createElement('span');
                nameSpan.className = 'roster-list-item__name';
                nameSpan.textContent = player.player_name;
                info.appendChild(nameSpan);

                if (player.position) {
                    player.position.split(',').map(s => s.trim()).filter(Boolean).forEach(pos => {
                        const badge = document.createElement('span');
                        badge.className = 'roster-list-item__pos';
                        badge.textContent = pos;
                        info.appendChild(badge);
                    });
                }

                item.appendChild(img);
                item.appendChild(info);
                listEl.appendChild(item);
            });

            // Memorial entry — always shown if her photo exists in the roster folder
            const marisolFile = rosterFiles.find(f => f.replace(/\.webp$/i, '').toLowerCase() === 'marisol');
            if (marisolFile) {
                const divider = document.createElement('div');
                divider.className = 'roster-list-memorial-divider';
                listEl.appendChild(divider);

                const card = document.createElement('div');
                card.className = 'roster-list-item roster-list-item--memorial';

                const mImg = document.createElement('img');
                mImg.src = 'roster/' + marisolFile;
                mImg.alt = 'Marisol';
                mImg.className = 'roster-list-item__img';

                const mInfo = document.createElement('div');
                mInfo.className = 'roster-list-item__info';

                const mName = document.createElement('span');
                mName.className = 'roster-list-item__name';
                mName.textContent = 'Marisol';

                const sf = document.createElement('img');
                sf.src = 'images/sunflower.webp';
                sf.alt = 'Sunflower';
                sf.className = 'roster-list-item__sunflower';

                mInfo.appendChild(mName);
                mInfo.appendChild(sf);
                card.appendChild(mImg);
                card.appendChild(mInfo);
                listEl.appendChild(card);
            }

        } catch (e) {
            console.error('Failed to load lineup:', e);
        }
    });
    </script>
</body>
</html>
