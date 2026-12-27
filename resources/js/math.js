import renderMathInElement from 'katex/contrib/auto-render';
import 'katex/dist/katex.min.css';

// A lone "$" stays a currency sign. "trust" stays off, so TeX cannot create links or load files.
export default (element) =>
    renderMathInElement(element, {
        delimiters: [
            { left: '$$', right: '$$', display: true },
            { left: '\\(', right: '\\)', display: false },
        ],
        throwOnError: false,
        trust: false,
    });
