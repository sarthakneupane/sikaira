// KaTeX is large, so it is only downloaded once some text actually contains maths.
export default async function renderMath(element) {
    if (!/\\\(|\$\$/.test(element.textContent)) {
        return;
    }

    const { default: render } = await import('./math');
    render(element);
}
