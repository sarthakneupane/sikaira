const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

// Numbers and their typed form compare equal, so retyping a value is not a change.
const snapshot = (form) => JSON.stringify(form, (key, value) => (typeof value === 'number' ? String(value) : value));

export default (state, hierarchy, uploadUrl, unsaved = false) => ({
    form: { ...state, options: state.options.map((option, index) => ({ ...option, key: index })) },
    hierarchy,
    nextKey: state.options.length,
    examination: '',
    tab: 'edit',
    language: 'both',
    newTag: '',
    uploading: 0,
    uploadError: '',
    saved: null,
    submitting: false,

    init() {
        // Covers links, reload and closing the tab. The browser supplies the wording.
        window.addEventListener('beforeunload', (event) => {
            if (!this.submitting && this.dirty) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
        window.addEventListener('pageshow', () => (this.submitting = false));

        const first = this.hierarchy.examinations.find((exam) => exam.levels.some((level) => this.form.level_ids.includes(level.id)));
        this.examination = String(first?.id ?? this.hierarchy.examinations[0]?.id ?? '');

        // Options are rendered after the selects, so choose the values again once they exist.
        this.$nextTick(() => {
            const { subject_id, chapter_id, topic_id } = this.form;
            Object.assign(this.form, { subject_id: '', chapter_id: '', topic_id: '' });
            this.$nextTick(() => {
                Object.assign(this.form, { subject_id, chapter_id, topic_id });
                this.saved = snapshot(this.form);
            });
        });
    },

    // "unsaved" is set when the form shows input from a save that was refused.
    get dirty() {
        return this.saved !== null && (unsaved || this.newTag.trim() !== '' || this.uploading > 0 || snapshot(this.form) !== this.saved);
    },

    // The chosen examination's levels, plus any already ticked elsewhere.
    get levels() {
        return this.hierarchy.examinations.flatMap((exam) =>
            exam.levels
                .filter((level) => String(exam.id) === this.examination || this.form.level_ids.includes(level.id))
                .map((level) => ({ id: level.id, name: String(exam.id) === this.examination ? level.name : `${exam.name} — ${level.name}` })),
        );
    },

    // Only subjects taught in every ticked level.
    get subjects() {
        const ticked = this.form.level_ids;

        return ticked.length ? this.hierarchy.subjects.filter((subject) => ticked.every((id) => subject.levels.includes(id))) : [];
    },

    get chapters() {
        return this.hierarchy.chapters.filter((chapter) => String(chapter.subject_id) === String(this.form.subject_id));
    },

    get topics() {
        const chapters = this.form.chapter_id ? [Number(this.form.chapter_id)] : this.chapters.map((chapter) => chapter.id);

        return this.hierarchy.topics.filter((topic) => chapters.includes(topic.chapter_id));
    },

    levelsChanged() {
        if (!this.subjects.some((subject) => String(subject.id) === String(this.form.subject_id))) {
            Object.assign(this.form, { subject_id: '', chapter_id: '', topic_id: '' });
        }
    },

    addOption() {
        if (this.form.options.length < 10) {
            this.form.options.push({ key: this.nextKey++, ne: '', en: '', image: null, correct: false });
        }
    },

    moveOption(index, step) {
        const target = index + step;

        if (target >= 0 && target < this.form.options.length) {
            const [option] = this.form.options.splice(index, 1);
            this.form.options.splice(target, 0, option);
        }
    },

    markCorrect(chosen) {
        this.form.options.forEach((option) => (option.correct = option === chosen));
    },

    addTag() {
        const tag = this.newTag.trim();

        if (tag && this.form.tags.length < 10 && !this.form.tags.includes(tag)) {
            this.form.tags.push(tag);
        }

        this.newTag = '';
    },

    async upload(event, assign) {
        const file = event.target.files[0];
        event.target.value = '';
        this.uploadError = '';

        if (!file) {
            return;
        }

        if (file.size > MAX_IMAGE_BYTES) {
            this.uploadError = 'Images must be 2 MB or smaller.';
            return;
        }

        const body = new FormData();
        body.append('image', file);
        this.uploading++;

        try {
            const response = await fetch(uploadUrl, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.$root.querySelector('[name=_token]').value },
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.errors?.image?.[0] ?? result.message);
            }

            assign(result);
        } catch (error) {
            this.uploadError = error.message || 'The image could not be uploaded.';
        } finally {
            this.uploading--;
        }
    },

    // Which languages the question is written in but some option is not.
    get missing() {
        return [
            ['ne', 'Nepali', this.form.question_text_ne],
            ['en', 'English', this.form.question_text_en],
        ]
            .filter(([code, , question]) => question.trim() && this.form.options.some((option) => !option[code].trim() && (option.ne.trim() || option.en.trim())))
            .map(([, name]) => name);
    },

    shows(code) {
        return this.language === 'both' || this.language === code;
    },

    letter(index) {
        return String.fromCharCode(65 + index);
    },
});
