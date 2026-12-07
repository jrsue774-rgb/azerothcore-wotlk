// bustos.js: retratos SVG propios de cada raza (dibujo original, sin arte de Blizzard).
// busto(raza, faccion, id) devuelve un <svg> en texto. raza = '' dibuja una silueta genérica.
(function () {
  const COLOR = {
    alianza:  ['#3f72c9', '#22427c'],
    horda:    ['#b5322f', '#6e1d1b'],
    amistoso: ['#4f9b5b', '#2c5e35']
  };

  // Cada raza: dibujo de la cabeza (va encima de cuello y hombros). Coordenadas en un lienzo de 200 x 200.
  const CABEZAS = {
    humano: `
      <rect x="88" y="112" width="24" height="34" fill="#d9a87f"/>
      <ellipse cx="100" cy="82" rx="34" ry="38" fill="#5e3f24"/>
      <ellipse cx="72" cy="94" rx="5" ry="8" fill="#e5b48b"/><ellipse cx="128" cy="94" rx="5" ry="8" fill="#e5b48b"/>
      <ellipse cx="100" cy="93" rx="28" ry="34" fill="#e9bc94"/>
      <path d="M70 84Q71 52 100 50Q129 52 130 84Q120 66 100 66Q80 66 70 84Z" fill="#5e3f24"/>
      <path d="M83 85h12M105 85h12" stroke="#4a311b" stroke-width="3" stroke-linecap="round"/>
      <circle cx="89" cy="93" r="3" fill="#2a2420"/><circle cx="111" cy="93" r="3" fill="#2a2420"/>
      <path d="M100 96v9" stroke="#c8936b" stroke-width="2.5" stroke-linecap="round"/>
      <path d="M91 113Q100 118 109 113" fill="none" stroke="#8a4b3a" stroke-width="2.5" stroke-linecap="round"/>`,

    enano: `
      <ellipse cx="68" cy="94" rx="5" ry="7" fill="#e0a07a"/><ellipse cx="132" cy="94" rx="5" ry="7" fill="#e0a07a"/>
      <ellipse cx="100" cy="92" rx="32" ry="31" fill="#e6a97f"/>
      <path d="M66 86Q67 50 100 48Q133 50 134 86Z" fill="#9aa4aa"/>
      <rect x="64" y="78" width="72" height="9" rx="3" fill="#c9a35a"/>
      <circle cx="100" cy="60" r="4" fill="#c9a35a"/>
      <circle cx="88" cy="94" r="3" fill="#2a2420"/><circle cx="112" cy="94" r="3" fill="#2a2420"/>
      <path d="M68 100Q70 156 100 166Q130 156 132 100Q120 116 100 112Q80 116 68 100Z" fill="#a4512a"/>
      <path d="M100 118v40M88 116v34M112 116v34" stroke="#7d3b1d" stroke-width="2" opacity=".6"/>
      <path d="M78 108Q90 100 100 106Q110 100 122 108Q112 114 100 110Q88 114 78 108Z" fill="#8e4322"/>
      <ellipse cx="100" cy="100" rx="7" ry="6" fill="#d58e66"/>`,

    elfo_noche: `
      <path d="M68 70Q58 120 64 152L80 150Q72 110 80 74Z" fill="#26506a"/><path d="M132 70Q142 120 136 152L120 150Q128 110 120 74Z" fill="#26506a"/>
      <rect x="89" y="114" width="22" height="32" fill="#8471bd"/>
      <path d="M76 92L26 56L78 106Z" fill="#9a86d6"/><path d="M124 92L174 56L122 106Z" fill="#9a86d6"/>
      <ellipse cx="100" cy="92" rx="26" ry="34" fill="#9a86d6"/>
      <path d="M72 88Q70 52 100 50Q130 52 128 88Q118 64 100 64Q82 64 72 88Z" fill="#2f6684"/>
      <path d="M82 84L96 87M118 84L104 87" stroke="#2c2350" stroke-width="2.5" stroke-linecap="round"/>
      <ellipse cx="89" cy="93" rx="6" ry="2.6" fill="#dffcff"/><ellipse cx="111" cy="93" rx="6" ry="2.6" fill="#dffcff"/>
      <ellipse cx="89" cy="93" rx="9" ry="5" fill="#bff6ff" opacity=".25"/><ellipse cx="111" cy="93" rx="9" ry="5" fill="#bff6ff" opacity=".25"/>
      <path d="M93 112Q100 115 107 112" fill="none" stroke="#5b4592" stroke-width="2" stroke-linecap="round"/>
      <path d="M84 100l-4 8M116 100l4 8" stroke="#6b54a8" stroke-width="2" opacity=".7"/>`,

    gnomo: `
      <circle cx="60" cy="84" r="15" fill="#ff8fc8"/><circle cx="140" cy="84" r="15" fill="#ff8fc8"/>
      <ellipse cx="100" cy="100" rx="38" ry="36" fill="#f2c6a4"/>
      <path d="M78 66Q88 42 100 56Q112 40 122 66Q110 58 100 62Q90 58 78 66Z" fill="#ff8fc8"/>
      <rect x="64" y="70" width="72" height="6" fill="#5a4330"/>
      <circle cx="86" cy="73" r="12" fill="#6a5038" stroke="#d8b264" stroke-width="3"/><circle cx="114" cy="73" r="12" fill="#6a5038" stroke="#d8b264" stroke-width="3"/>
      <circle cx="86" cy="73" r="7" fill="#8fd6ff"/><circle cx="114" cy="73" r="7" fill="#8fd6ff"/>
      <circle cx="84" cy="71" r="2.5" fill="#fff" opacity=".8"/><circle cx="112" cy="71" r="2.5" fill="#fff" opacity=".8"/>
      <circle cx="88" cy="100" r="4.5" fill="#2a2420"/><circle cx="112" cy="100" r="4.5" fill="#2a2420"/>
      <circle cx="89.5" cy="98.5" r="1.4" fill="#fff"/><circle cx="113.5" cy="98.5" r="1.4" fill="#fff"/>
      <ellipse cx="100" cy="110" rx="7" ry="6" fill="#e8a988"/>
      <path d="M88 120Q100 129 112 120" fill="none" stroke="#9a4b3c" stroke-width="2.5" stroke-linecap="round"/>
      <circle cx="78" cy="112" r="5" fill="#f2a2a0" opacity=".5"/><circle cx="122" cy="112" r="5" fill="#f2a2a0" opacity=".5"/>`,

    draenei: `
      <rect x="88" y="114" width="24" height="32" fill="#6a8fcf"/>
      <path d="M92 120Q88 142 80 154M108 120Q112 142 120 154M100 124v26" stroke="#7fa3e3" stroke-width="5" stroke-linecap="round" fill="none"/>
      <ellipse cx="100" cy="92" rx="27" ry="34" fill="#7fa3e3"/>
      <path d="M86 66Q70 34 44 40Q64 48 78 74Z" fill="#3b3550"/><path d="M114 66Q130 34 156 40Q136 48 122 74Z" fill="#3b3550"/>
      <path d="M100 58l5 14h-10z" fill="#5f84c4"/>
      <path d="M76 82Q74 60 100 56Q126 60 124 82Q114 70 100 70Q86 70 76 82Z" fill="#2d2a44"/>
      <ellipse cx="89" cy="93" rx="6" ry="3" fill="#f2fbff"/><ellipse cx="111" cy="93" rx="6" ry="3" fill="#f2fbff"/>
      <ellipse cx="89" cy="93" rx="9" ry="5" fill="#cde9ff" opacity=".3"/><ellipse cx="111" cy="93" rx="9" ry="5" fill="#cde9ff" opacity=".3"/>
      <path d="M100 97l-3 9h6z" fill="#6a8fcf"/>
      <path d="M92 113Q100 116 108 113" fill="none" stroke="#3f5c96" stroke-width="2.2" stroke-linecap="round"/>`,

    orco: `
      <rect x="84" y="114" width="32" height="32" fill="#5d8a3b"/>
      <path d="M72 86L60 76L70 98Z" fill="#6e9a48"/><path d="M128 86L140 76L130 98Z" fill="#6e9a48"/>
      <ellipse cx="100" cy="90" rx="32" ry="32" fill="#6e9a48"/>
      <ellipse cx="100" cy="112" rx="30" ry="18" fill="#6e9a48"/>
      <path d="M70 84Q100 70 130 84L128 92Q100 80 72 92Z" fill="#4c7130"/>
      <circle cx="88" cy="92" r="3.2" fill="#5a1a10"/><circle cx="112" cy="92" r="3.2" fill="#5a1a10"/>
      <path d="M94 100h12l-3 8h-6z" fill="#5b8638"/>
      <path d="M86 118Q100 124 114 118" fill="none" stroke="#3c5a24" stroke-width="3" stroke-linecap="round"/>
      <path d="M84 120L79 99L91 117Z" fill="#f2ead2"/><path d="M116 120L121 99L109 117Z" fill="#f2ead2"/>
      <ellipse cx="100" cy="54" rx="9" ry="11" fill="#1d1d1d"/><rect x="92" y="60" width="16" height="5" fill="#c9a35a"/>`,

    no_muerto: `
      <rect x="91" y="112" width="18" height="34" fill="#9f9b82"/>
      <path d="M92 118h16M92 126h16M92 134h16" stroke="#6f6b58" stroke-width="2"/>
      <path d="M76 70Q68 100 72 136M124 70Q134 100 128 132M84 62Q78 90 82 120" stroke="#3b3a30" stroke-width="3" fill="none" stroke-linecap="round"/>
      <ellipse cx="100" cy="90" rx="26" ry="32" fill="#b8b49a"/>
      <path d="M76 82Q76 56 100 56Q124 56 124 82Q112 68 100 68Q88 68 76 82Z" fill="#3b3a30"/>
      <ellipse cx="84" cy="104" rx="5" ry="8" fill="#8f8b73"/><ellipse cx="116" cy="104" rx="5" ry="8" fill="#8f8b73"/>
      <ellipse cx="89" cy="89" rx="7.5" ry="6.5" fill="#24231d"/><ellipse cx="111" cy="89" rx="7.5" ry="6.5" fill="#24231d"/>
      <circle cx="89" cy="89" r="2.6" fill="#f7e86a"/><circle cx="111" cy="89" r="2.6" fill="#f7e86a"/>
      <circle cx="89" cy="89" r="5" fill="#f7e86a" opacity=".25"/><circle cx="111" cy="89" r="5" fill="#f7e86a" opacity=".25"/>
      <path d="M100 96l-4 8h8z" fill="#3a382e"/>
      <path d="M100 110h22v10Q112 126 100 122Z" fill="#ece5c8"/>
      <path d="M104 110v12M109 110v13M114 110v11M119 110v9" stroke="#8f8a70" stroke-width="1.5"/>
      <path d="M86 112h14" stroke="#5c5947" stroke-width="2.5" stroke-linecap="round"/>`,

    tauren: `
      <rect x="82" y="112" width="36" height="34" fill="#7a4e32"/>
      <path d="M74 72Q42 66 38 32Q56 56 80 62Z" fill="#ece0c4"/><path d="M126 72Q158 66 162 32Q144 56 120 62Z" fill="#ece0c4"/>
      <ellipse cx="64" cy="88" rx="15" ry="6" fill="#7a4e32" transform="rotate(-12 64 88)"/><ellipse cx="136" cy="88" rx="15" ry="6" fill="#7a4e32" transform="rotate(12 136 88)"/>
      <ellipse cx="100" cy="86" rx="30" ry="30" fill="#8a5a3a"/>
      <path d="M86 60Q100 48 114 60Q100 56 86 60Z" fill="#3a2618"/>
      <ellipse cx="100" cy="113" rx="23" ry="17" fill="#b98460"/>
      <ellipse cx="91" cy="114" rx="4" ry="5" fill="#4a2c1c"/><ellipse cx="109" cy="114" rx="4" ry="5" fill="#4a2c1c"/>
      <path d="M93 122a7 7 0 0 0 14 0" fill="none" stroke="#d8b264" stroke-width="2.5"/>
      <circle cx="86" cy="86" r="3.2" fill="#1e140c"/><circle cx="114" cy="86" r="3.2" fill="#1e140c"/>
      <path d="M80 80l10 2M120 80l-10 2" stroke="#5a3a24" stroke-width="2.5" stroke-linecap="round"/>`,

    trol: `
      <rect x="89" y="114" width="22" height="32" fill="#548c99"/>
      <path d="M76 90L22 80L76 102Z" fill="#5f9aa8"/><path d="M124 90L178 80L124 102Z" fill="#5f9aa8"/>
      <ellipse cx="100" cy="92" rx="26" ry="34" fill="#5f9aa8"/>
      <path d="M90 62Q100 6 112 60Q101 54 90 62Z" fill="#d23a2a"/>
      <path d="M82 86l12 3M118 86l-12 3" stroke="#2f5560" stroke-width="2.5" stroke-linecap="round"/>
      <circle cx="89" cy="93" r="3" fill="#ffe38a"/><circle cx="111" cy="93" r="3" fill="#ffe38a"/>
      <path d="M97 94Q100 108 104 106Q100 110 96 106Z" fill="#4f8592"/>
      <path d="M90 116Q100 120 110 116" fill="none" stroke="#2f5560" stroke-width="2.5" stroke-linecap="round"/>
      <path d="M88 118Q66 108 70 76Q78 102 94 112Z" fill="#f2ead2"/><path d="M112 118Q134 108 130 76Q122 102 106 112Z" fill="#f2ead2"/>`,

    elfo_sangre: `
      <path d="M70 72Q62 116 68 146L82 144Q74 108 82 76Z" fill="#e0b84f"/><path d="M130 72Q138 116 132 146L118 144Q126 108 118 76Z" fill="#e0b84f"/>
      <rect x="89" y="114" width="22" height="32" fill="#e6bf98"/>
      <path d="M76 92L34 62L78 104Z" fill="#f3d2ae"/><path d="M124 92L166 62L122 104Z" fill="#f3d2ae"/>
      <ellipse cx="100" cy="92" rx="26" ry="34" fill="#f3d2ae"/>
      <path d="M72 90Q68 50 102 50Q132 52 128 90Q122 70 104 66Q96 80 74 90Z" fill="#f2cf63"/>
      <path d="M83 86l12 2M117 86l-12 2" stroke="#b8902e" stroke-width="2.5" stroke-linecap="round"/>
      <ellipse cx="89" cy="93" rx="6" ry="2.8" fill="#a8ff8a"/><ellipse cx="111" cy="93" rx="6" ry="2.8" fill="#a8ff8a"/>
      <ellipse cx="89" cy="93" rx="9" ry="5" fill="#8dff7a" opacity=".25"/><ellipse cx="111" cy="93" rx="9" ry="5" fill="#8dff7a" opacity=".25"/>
      <path d="M100 97v8" stroke="#d9ad86" stroke-width="2.2" stroke-linecap="round"/>
      <path d="M93 113Q100 116 107 113" fill="none" stroke="#b8705a" stroke-width="2.2" stroke-linecap="round"/>`,

    '': `
      <rect x="88" y="112" width="24" height="34" fill="#0d151a"/>
      <ellipse cx="100" cy="88" rx="30" ry="36" fill="#0d151a"/>`
  };

  window.busto = function (raza, faccion, id) {
    const [c1, c2] = COLOR[faccion] || COLOR.alianza;
    const cabeza = CABEZAS[raza] ?? CABEZAS[''];
    const g = 'g' + id, k = 'k' + id;
    const armadura = raza ? c2 : '#0d151a';
    return `<svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
      <defs>
        <radialGradient id="${g}" cx="50%" cy="35%" r="70%"><stop offset="0" stop-color="${c1}"/><stop offset="1" stop-color="#121b21"/></radialGradient>
        <clipPath id="${k}"><circle cx="100" cy="100" r="96"/></clipPath>
      </defs>
      <circle cx="100" cy="100" r="96" fill="url(#${g})"/>
      <g clip-path="url(#${k})">
        <path d="M24 210Q26 150 100 140Q174 150 176 210Z" fill="${armadura}"/>
        ${raza ? `<path d="M52 160Q100 146 148 160" fill="none" stroke="#e3b84f" stroke-width="3" opacity=".8"/>
        <circle cx="100" cy="166" r="6" fill="#e3b84f"/>` : ''}
        ${cabeza}
      </g>
      <circle cx="100" cy="100" r="96" fill="none" stroke="#e3b84f" stroke-width="4"/>
    </svg>`;
  };
})();
