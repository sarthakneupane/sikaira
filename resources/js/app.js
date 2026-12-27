import Alpine from 'alpinejs';
import questionEditor from './question-editor';
import renderMath from './render-math';

window.Alpine = Alpine;

Alpine.data('questionEditor', questionEditor);

// Like x-text, then typesets any maths. Never uses innerHTML for the source text.
Alpine.directive('math', (element, { expression }, { evaluateLater, effect }) => {
    const value = evaluateLater(expression);

    effect(() =>
        value((text) => {
            element.textContent = text ?? '';
            renderMath(element);
        }),
    );
});

Alpine.start();

document.querySelectorAll('[data-math]').forEach(renderMath);
