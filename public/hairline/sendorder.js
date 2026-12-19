/**
 * Sendorder: a phone standing on its edge, leaning back a little. Its screen
 * holds a shopping bag, and above the bag a chat bubble: the order, about to
 * go. The pointer lifts the bubble up and out of the phone, higher the higher
 * the pointer, and the bag tilts toward it. The slider is how far the bubble
 * can rise.
 *
 * The pattern: a continuous answer. Two springs (lift and tilt) follow the
 * pointer; which part is named and bright is picked from the rest pose's
 * screen line, which never moves.
 */
const {
  Cam, clamp, fillet, fit, hull, open, poly, proj, rad, rrect, seg,
  spring, stepS, disposer, mk, place, pointer, reflect, register, facing,
} = HL;

const W = 72, H = 132, T = 7, R = 11, LEAN = -8;
const BAG = { u: W / 2, v: 18 }, BUB = { u: W / 2 + 3, v: 70 };
const TILT = 16, REST_TILT = -5, REST_LIFT = 5;

/** A point on the phone's plane: u across, v up the screen, d out of it (0 is the back). */
function plane(P) {
  const s = Math.sin(rad(LEAN)), c = Math.cos(rad(LEAN));
  return (u, v, d) => P(u, v * s + d * c, v * c - d * s);
}

/** The bag's outline and handle, in its own frame (base centre at 0,0). */
const BODY = fillet([[-15, 0], [15, 0], [12.5, 27], [-12.5, 27]], [3, 3, 2, 2]);
const HANDLE = Array.from({ length: 13 }, (_, k) => {
  const a = Math.PI * (k / 12);
  return [-6.5 * Math.cos(a), 27 + 8 * Math.sin(a)];
});
/** The bubble, with its tail at the lower left, in its own frame. */
const BUBBLE = fillet([[-20, 3], [-24, -6], [-11, 0], [20, 0], [20, 24], [-20, 24]], [1, 0.8, 2, 5, 5, 5]);

function mount({ stage, svg, read }, value) {
  const bag = disposer();
  let top = value;

  // fitted to the phone and the bubble at its highest, so nothing leaves the frame at either end of the slider
  const C = Cam(45, 0.5, 1.75);
  const sL = Math.sin(rad(LEAN)), cL = Math.cos(rad(LEAN));
  const w = (u, v, d) => [u, v * sL + d * cL, v * cL - d * sL];
  const MAXL = 42;
  fit(C, [w(0, 0, 0), w(W, 0, T), w(0, H, 0), w(W, H, T), w(BUB.u - 24, BUB.v + MAXL + 24, T + 3 + MAXL * 0.5),
    w(BUB.u + 20, BUB.v + MAXL + 24, T + 3 + MAXL * 0.5), [0, 0, -14]], 200, 166);
  const P = proj(C), Q = plane(P), front = facing(C);

  const g = mk("g", {}, svg);
  reflect(svg, g, P, front, rrect(0, 0, W, T, 2, 4), 0, 14);

  // the phone: a rounded slab, its face as the crease, the screen and the speaker slot inside it
  const ring = rrect(0, 0, W, H, R, 6), inset = rrect(1.4, 1.4, W - 1.4, H - 1.4, R - 1.4, 6);
  const at = (pts, d) => pts.map((q) => Q(q.u, q.v, d));
  mk("path", { d: poly(hull(at(ring, 0).concat(at(ring, T)))), class: "sil" }, g);
  mk("path", { d: poly(at(inset, T)), class: "nf lo" }, g);
  mk("path", { d: poly(at(rrect(4.5, 10, W - 4.5, H - 10, R - 4, 6), T)), class: "nf" }, g);
  mk("path", { d: poly(at(rrect(W / 2 - 7, H - 6.5, W / 2 + 7, H - 4.5, 1, 3), T)), class: "nf lo" }, g);

  // the bag: a thin plate standing off the screen, its back first
  const bBack = mk("path", { class: "lo" }, g), bFace = mk("path", { class: "sil" }, g);
  const bLines = mk("path", { class: "nf lo" }, g), bHandle = mk("path", { class: "nf" }, g);
  // the bubble: the same, nearer, with two lines of message and the tick that says it went
  const mBack = mk("path", { class: "lo" }, g), mFace = mk("path", { class: "sil" }, g);
  const mLines = mk("path", { class: "nf lo" }, g);
  const tick = mk("circle", { r: 1.6, class: "dot" }, g);

  const lift = spring(REST_LIFT), tilt = spring(REST_TILT);
  let lastL = NaN, lastT = NaN;

  function drawBag(a) {
    const s = Math.sin(rad(-a)), c = Math.cos(rad(-a));
    const to = (d) => ([x, y]) => Q(BAG.u + x * c - y * s, BAG.v + x * s + y * c, d);
    bBack.setAttribute("d", poly(BODY.map(to(T + 1))));
    bFace.setAttribute("d", poly(BODY.map(to(T + 3))));
    bLines.setAttribute("d", seg(to(T + 3)([-13.4, 21]), to(T + 3)([13.4, 21])));
    bHandle.setAttribute("d", open(HANDLE.map(to(T + 3))));
  }

  function drawBubble(L) {
    const d = T + 3 + L * 0.5, to = (dd) => ([x, y]) => Q(BUB.u + x, BUB.v + L + y, dd);
    mBack.setAttribute("d", poly(BUBBLE.map(to(d - 2))));
    mFace.setAttribute("d", poly(BUBBLE.map(to(d))));
    mLines.setAttribute("d", seg(to(d)([-14, 16]), to(d)([12, 16])) + seg(to(d)([-14, 9]), to(d)([2, 9])));
    place(tick, to(d)([13, 6.5]));
  }

  const B = register(stage, (dt) => {
    const m1 = stepS(lift, dt), m2 = stepS(tilt, dt);
    const L = Math.round(lift.x * 100) / 100, A = Math.round(tilt.x * 100) / 100;
    if (L !== lastL) { drawBubble(L); lastL = L; }
    if (A !== lastT) { drawBag(A); lastT = A; }
    return m1 || m2;
  });
  bag.add(B.unregister);

  // fixed screen lines from the rest pose: the phone's foot, its top, its middle, its centre line
  const foot = Q(W / 2, 0, T)[1], head = Q(W / 2, H, T)[1], mid = Q(W / 2, 58, T)[1], cx = Q(W / 2, H / 2, T)[0];

  let part = "";
  function choose(name) {
    if (name === part) return;
    part = name;
    mFace.classList.toggle("hi", name === "sent");
    bFace.classList.toggle("hi", name === "basket");
    tick.classList.toggle("m", name !== "");
    read.textContent = name || "rest";
  }

  bag.add(pointer(stage, {
    move: ([x, y]) => {
      // higher pointer, higher bubble, with a floor so the bubble always answers; the bag leans toward x
      lift.t = top * clamp((foot - y) / (foot - head), 0.2, 1);
      tilt.t = TILT * clamp((x - cx) / 90, -1, 1);
      choose(y < mid ? "sent" : "basket");
      B.wake();
    },
    leave: () => { lift.t = REST_LIFT; tilt.t = REST_TILT; choose(""); B.wake(); },
  }));
  bag.add(() => svg.replaceChildren());
  drawBag(REST_TILT); drawBubble(REST_LIFT);

  return {
    set: (v) => { top = v; },
    destroy: bag.dispose,
  };
}

hairline({
  name: "sendorder",
  means: "A shop on a phone: the pointer lifts the order out as a chat bubble, and the bag leans toward it.",
  rules: [1, 3, 5, 8],
  range: [18, 30, 42],
  tour: [[185, 220], [150, 105], [255, 60], null],
  mount,
});
