// Music panels (livewire/partials/music-clip.blade.php): choose the part of the song that plays, the way
// Instagram does. The song is drawn as a waveform; a box as long as the chosen length is dragged along it
// (or moved with the arrow keys) to set where the part starts. The chosen part can be listened to here, and
// is saved through the Livewire method named in "save" as (startAt, clip) once the box is let go.

const BARS = 64;

function peaksOf(buffer) {
    const data = buffer.getChannelData(0);
    const block = Math.max(1, Math.floor(data.length / BARS));
    const peaks = [];

    for (let bar = 0; bar < BARS; bar++) {
        let peak = 0;
        // Every 16th sample is plenty to find a block's loudest point, and keeps long songs quick.
        for (let i = bar * block; i < (bar + 1) * block && i < data.length; i += 16) {
            peak = Math.max(peak, Math.abs(data[i]));
        }
        peaks.push(peak);
    }

    const loudest = Math.max(...peaks) || 1;

    return peaks.map((peak) => peak / loudest);
}

const format = (seconds) => {
    const whole = Math.max(0, Math.round(seconds));

    return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`;
};

export function registerMusicClip(Alpine) {
    Alpine.data('musicClip', (config) => ({
        start: config.start,
        clip: config.clip,
        duration: 0,
        peaks: Array(BARS).fill(0.35),
        playing: false,
        position: 0,
        audio: null,
        timer: null,

        init() {
            this.audio = new Audio(config.url);
            this.audio.preload = 'metadata';
            this.audio.addEventListener('loadedmetadata', () => {
                this.duration = this.duration || this.audio.duration;
                this.keepInRange();
            });
            this.audio.addEventListener('timeupdate', () => {
                this.position = this.audio.currentTime;
                if (this.playing && this.audio.currentTime >= this.start + this.length) {
                    this.stop();
                }
            });
            this.audio.addEventListener('pause', () => { this.playing = false; });

            // The waveform is only a picture; without it (old browser, decoding fails) the bars stay flat.
            const Context = window.AudioContext || window.webkitAudioContext;
            if (Context) {
                fetch(config.url)
                    .then((response) => response.arrayBuffer())
                    .then((bytes) => {
                        const context = new Context();
                        return context.decodeAudioData(bytes).finally(() => context.close());
                    })
                    .then((buffer) => {
                        this.peaks = peaksOf(buffer);
                        this.duration = buffer.duration;
                        this.keepInRange();
                    })
                    .catch(() => {});
            }
        },

        destroy() {
            this.audio?.pause();
            clearTimeout(this.timer);
        },

        get ready() {
            return this.duration > 0;
        },

        // Seconds that play: the chosen length, or from the start to the end of the song.
        get length() {
            return this.clip > 0 ? Math.min(this.clip, this.duration) : Math.max(0, this.duration - this.start);
        },

        get latestStart() {
            const room = this.clip > 0 ? this.duration - this.clip : this.duration - 1;

            return Math.max(0, Math.floor(Math.min(config.maxStart, room)));
        },

        get left() {
            return this.ready ? (this.start / this.duration) * 100 : 0;
        },

        get width() {
            return this.ready ? (this.length / this.duration) * 100 : 100;
        },

        get playhead() {
            return this.ready ? (this.position / this.duration) * 100 : 0;
        },

        get label() {
            return this.ready ? `${format(this.start)} – ${format(this.start + this.length)}` : '';
        },

        inside(bar) {
            const at = ((bar + 0.5) / BARS) * 100;

            return at >= this.left && at <= this.left + this.width;
        },

        keepInRange() {
            if (this.ready) {
                this.start = Math.min(Math.max(0, this.start), this.latestStart);
            }
        },

        setLength(seconds) {
            this.clip = seconds;
            this.keepInRange();
            this.save(0);
        },

        moveTo(seconds) {
            this.start = Math.round(seconds);
            this.keepInRange();
            if (this.playing) {
                this.audio.currentTime = this.start;
            }
        },

        // Press on the box to drag it, or anywhere on the track to put the part there.
        grab(event) {
            if (! this.ready || event.button !== 0) {
                return;
            }

            const track = this.$refs.track.getBoundingClientRect();
            const secondsAt = (x) => ((x - track.left) / track.width) * this.duration;
            const onBox = event.target.closest('[data-clip-box]') !== null;
            const grip = onBox ? secondsAt(event.clientX) - this.start : (this.clip > 0 ? this.length / 2 : 0);

            this.moveTo(secondsAt(event.clientX) - grip);
            this.$refs.box.focus({ preventScroll: true });

            const move = (moveEvent) => this.moveTo(secondsAt(moveEvent.clientX) - grip);
            const up = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', up);
                this.save();
            };

            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', up);
            event.preventDefault();
        },

        key(event) {
            const step = event.shiftKey ? 5 : 1;
            const moves = { ArrowLeft: -step, ArrowDown: -step, ArrowRight: step, ArrowUp: step };

            if (event.key in moves) {
                this.moveTo(this.start + moves[event.key]);
            } else if (event.key === 'Home') {
                this.moveTo(0);
            } else if (event.key === 'End') {
                this.moveTo(this.latestStart);
            } else {
                return;
            }

            event.preventDefault();
            this.save();
        },

        // Keys and drags save once things settle, not on every step.
        save(delay = 500) {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.$wire[config.save](this.start, this.clip), delay);
        },

        toggle() {
            if (this.playing) {
                this.stop();

                return;
            }

            this.audio.currentTime = this.start;
            this.audio.play().then(() => { this.playing = true; }).catch(() => {});
        },

        stop() {
            this.audio.pause();
            this.playing = false;
        },
    }));
}
