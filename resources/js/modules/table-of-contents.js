/**
 * Table of contents: marks the link of the section being read with aria-current="location" as the
 * page scrolls. The links work without this; it only adds the highlight.
 */
const REACHED_OFFSET = 128; // px from the viewport top; just below where a linked heading lands (scroll-margin 7rem)

let toc = null;
let listening = false;
let frame = null;

function update() {
    frame = null;
    if (!toc) return;

    let current = null;
    for (const heading of toc.headings) {
        if (heading.getBoundingClientRect().top > REACHED_OFFSET) break;
        current = heading;
    }

    toc.links.forEach((link) => {
        if (current && link.hash === `#${current.id}`) {
            link.setAttribute('aria-current', 'location');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

function schedule() {
    if (!frame) frame = requestAnimationFrame(update);
}

export function initTableOfContents() {
    toc = null;
    const nav = document.querySelector('[data-toc]');
    if (!nav) return;

    const links = Array.from(nav.querySelectorAll('a[href^="#"]'));
    const headings = links.map((link) => document.getElementById(link.hash.slice(1))).filter(Boolean);
    if (!headings.length) return;

    toc = { links, headings };

    if (!listening) {
        listening = true;
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule, { passive: true });
    }

    update();
}
