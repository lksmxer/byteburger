/**
 * ByteBurger – étlap adatok (statikus verzió)
 * Minden termék EGY kártya; a méretek az `options` tömbben vannak beágyazva.
 */

const MENU_CATEGORIES = [
  { id: 'burger',       label: 'Burgerek',     emoji: '🍔' },
  { id: 'fries',        label: 'Köretek',      emoji: '🍟' },
  { id: 'sweet-potato', label: 'Édesburgonya', emoji: '🍠' },
  { id: 'sauce',        label: 'Szószok',      emoji: '🥫' },
  { id: 'drink',        label: 'Italok',       emoji: '🥤' }
];

const MENU = [
  /* ---------- Burgerek (10) – alapértelmezett "Normál" opcióval ---------- */
  {
    id: 'byteburger-classic',
    name: 'ByteBurger Classic',
    description: 'Klasszikus marhahúspogácsa friss salátával, paradicsommal és házi szósszal.',
    category: 'burger', emoji: '🍔', image: 'images/byteburger-classic.jpg',
    options: [ { id: 'byteburger-classic', name: 'Normál', price: 1890 } ]
  },
  {
    id: 'sajtburger-deluxe',
    name: 'Sajtburger Deluxe',
    description: 'Dupla cheddar sajt, pirított hagyma és krémes sajtszósz.',
    category: 'burger', emoji: '🧀', image: 'images/sajtburger-deluxe.jpg',
    options: [ { id: 'sajtburger-deluxe', name: 'Normál', price: 2190 } ]
  },
  {
    id: 'dupla-husu-byte',
    name: 'Dupla Húsú Byte',
    description: 'Két lédús marhahúspogácsa egy zsemlében, extra energiával.',
    category: 'burger', emoji: '🍔', image: 'images/dupla-husu-byte.jpg',
    options: [ { id: 'dupla-husu-byte', name: 'Normál', price: 2690 } ]
  },
  {
    id: 'bbq-bacon-burger',
    name: 'BBQ Bacon Burger',
    description: 'Füstölt bacon, ropogós hagymakarika és füstös BBQ szósz.',
    category: 'burger', emoji: '🥓', image: 'images/bbq-bacon-burger.jpg',
    options: [ { id: 'bbq-bacon-burger', name: 'Normál', price: 2490 } ]
  },
  {
    id: 'csirke-crispy-burger',
    name: 'Csirke Crispy Burger',
    description: 'Ropogósra sült csirkemell friss zöldségekkel és tartárral.',
    category: 'burger', emoji: '🍗', image: 'images/csirke-crispy-burger.jpg',
    options: [ { id: 'csirke-crispy-burger', name: 'Normál', price: 2090 } ]
  },
  {
    id: 'veggie-burger',
    name: 'Veggie Burger',
    description: 'Növényi pogácsa, avokádókrém és friss saláta a zöldségevőknek.',
    category: 'burger', emoji: '🥬', image: 'images/veggie-burger.jpg',
    options: [ { id: 'veggie-burger', name: 'Normál', price: 1990 } ]
  },
  {
    id: 'spicy-jalapeno-burger',
    name: 'Spicy Jalapeño Burger',
    description: 'Jalapeño paprika, csípős szósz és ropogós hagyma a bátraknak.',
    category: 'burger', emoji: '🌶️', image: 'images/spicy-jalapeno-burger.jpg',
    options: [ { id: 'spicy-jalapeno-burger', name: 'Normál', price: 2290 } ]
  },
  {
    id: 'mushroom-swiss-burger',
    name: 'Mushroom Swiss Burger',
    description: 'Pirított gomba és olvadt svájci sajt krémes mártással.',
    category: 'burger', emoji: '🍄', image: 'images/mushroom-swiss-burger.jpg',
    options: [ { id: 'mushroom-swiss-burger', name: 'Normál', price: 2390 } ]
  },
  {
    id: 'fish-burger',
    name: 'Fish Burger',
    description: 'Ropogós halfilé tartármártással és friss salátával.',
    category: 'burger', emoji: '🐟', image: 'images/fish-burger.jpg',
    options: [ { id: 'fish-burger', name: 'Normál', price: 2190 } ]
  },
  {
    id: 'mega-byte-burger',
    name: 'Mega Byte Burger',
    description: 'Dupla hús, dupla sajt – a legendás óriás a nagy éhségre.',
    category: 'burger', emoji: '👑', image: 'images/mega-byte-burger.jpg',
    badge: '200★ item',
    options: [ { id: 'mega-byte-burger', name: 'Normál', price: 2990 } ]
  },

  /* ---------- Sültkrumpli (1 kártya, 3 méret) ---------- */
  {
    id: 'fries',
    name: 'Sültkrumpli',
    description: 'Ropogós, aranysárga hasábburgonya – három méretben.',
    category: 'fries', emoji: '🍟', image: 'images/fries.jpg',
    options: [
      { id: 'fries-small',  name: 'Kis',     price: 590 },
      { id: 'fries-medium', name: 'Közepes', price: 790 },
      { id: 'fries-large',  name: 'Nagy',    price: 990 }
    ]
  },

  /* ---------- Édesburgonya (1 kártya, 2 méret) ---------- */
  {
    id: 'sweet-potato',
    name: 'Édesburgonya sültkrumpli',
    description: 'Karamellizált, édeskés édesburgonya-hasábok – két méretben.',
    category: 'sweet-potato', emoji: '🍠', image: 'images/sweet-potato.jpg',
    options: [
      { id: 'sweet-small', name: 'Kis',  price: 790 },
      { id: 'sweet-large', name: 'Nagy', price: 1190 }
    ]
  },

  /* ---------- Szószok (5) – alapértelmezett opcióval ---------- */
  {
    id: 'sauce-ketchup',
    name: 'Ketchup',
    description: 'Klasszikus paradicsomos ketchup.',
    category: 'sauce', emoji: '🍅', image: 'images/sauce-ketchup.jpg',
    options: [ { id: 'sauce-ketchup', name: 'Normál', price: 190 } ]
  },
  {
    id: 'sauce-mayo',
    name: 'Majonéz',
    description: 'Krémes, házias majonéz.',
    category: 'sauce', emoji: '🥚', image: 'images/sauce-mayo.jpg',
    options: [ { id: 'sauce-mayo', name: 'Normál', price: 190 } ]
  },
  {
    id: 'sauce-bbq',
    name: 'BBQ szósz',
    description: 'Füstös, édeskés barbecue szósz.',
    category: 'sauce', emoji: '🔥', image: 'images/sauce-bbq.jpg',
    options: [ { id: 'sauce-bbq', name: 'Normál', price: 250 } ]
  },
  {
    id: 'sauce-hot',
    name: 'Csípős szósz',
    description: 'Intenzíven csípős, chili-alapú szósz.',
    category: 'sauce', emoji: '🌶️', image: 'images/sauce-hot.jpg',
    options: [ { id: 'sauce-hot', name: 'Normál', price: 250 } ]
  },
  {
    id: 'sauce-garlic',
    name: 'Fokhagymás szósz',
    description: 'Krémes, fokhagymás mártogatós.',
    category: 'sauce', emoji: '🧄', image: 'images/sauce-garlic.jpg',
    options: [ { id: 'sauce-garlic', name: 'Normál', price: 250 } ]
  },

  /* ---------- Italok (5, egyenként 3 méret) ---------- */
  {
    id: 'drink-cola',
    name: 'Kóla',
    description: 'Klasszikus, jól behűtött szénsavas üdítő.',
    category: 'drink', emoji: '🥤', image: 'images/drink-cola.jpg',
    options: [
      { id: 'drink-cola-03',  name: '0,3l',  price: 490 },
      { id: 'drink-cola-05',  name: '0,5l',  price: 590 },
      { id: 'drink-cola-075', name: '0,75l', price: 690 }
    ]
  },
  {
    id: 'drink-orange',
    name: 'Narancslé',
    description: '100%-os frissen facsart narancslé.',
    category: 'drink', emoji: '🍊', image: 'images/drink-orange.jpg',
    options: [
      { id: 'drink-orange-03',  name: '0,3l',  price: 490 },
      { id: 'drink-orange-05',  name: '0,5l',  price: 590 },
      { id: 'drink-orange-075', name: '0,75l', price: 690 }
    ]
  },
  {
    id: 'drink-water',
    name: 'Ásványvíz',
    description: 'Szénsavmentes ásványvíz.',
    category: 'drink', emoji: '💧', image: 'images/drink-water.jpg',
    options: [
      { id: 'drink-water-03',  name: '0,3l',  price: 390 },
      { id: 'drink-water-05',  name: '0,5l',  price: 490 },
      { id: 'drink-water-075', name: '0,75l', price: 590 }
    ]
  },
  {
    id: 'drink-ice-tea',
    name: 'Jeges tea',
    description: 'Frissítő, citromos jeges tea.',
    category: 'drink', emoji: '🧋', image: 'images/drink-ice-tea.jpg',
    options: [
      { id: 'drink-ice-tea-03',  name: '0,3l',  price: 490 },
      { id: 'drink-ice-tea-05',  name: '0,5l',  price: 590 },
      { id: 'drink-ice-tea-075', name: '0,75l', price: 690 }
    ]
  },
  {
    id: 'drink-lemonade',
    name: 'Limonádé',
    description: 'Házi készítésű, friss citromos limonádé.',
    category: 'drink', emoji: '🍋', image: 'images/drink-lemonade.jpg',
    options: [
      { id: 'drink-lemonade-03',  name: '0,3l',  price: 590 },
      { id: 'drink-lemonade-05',  name: '0,5l',  price: 690 },
      { id: 'drink-lemonade-075', name: '0,75l', price: 790 }
    ]
  }
];
