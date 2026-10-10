import { describe, it, expect, beforeEach, vi } from 'vitest';
import { soundEffects } from '../../themes/default/assets/js/core/sound-effects.js';

describe('SoundEffectsManager', () => {
    beforeEach(() => {
        localStorage.clear();
    });

    it('manages enabled state in localStorage', () => {
        expect(soundEffects.isEnabled()).toBe(true);
        soundEffects.setEnabled(false);
        expect(soundEffects.isEnabled()).toBe(false);
        soundEffects.setEnabled(true);
        expect(soundEffects.isEnabled()).toBe(true);
    });

    it('plays sounds without crashing when AudioContext is mocked', () => {
        const mockOsc = {
            type: 'sine',
            frequency: {
                setValueAtTime: vi.fn(),
                exponentialRampToValueAtTime: vi.fn(),
            },
            connect: vi.fn(),
            start: vi.fn(),
            stop: vi.fn(),
        };

        const mockGain = {
            gain: {
                setValueAtTime: vi.fn(),
                exponentialRampToValueAtTime: vi.fn(),
            },
            connect: vi.fn(),
        };

        window.AudioContext = class {
            constructor() {
                this.currentTime = 0;
                this.state = 'running';
                this.destination = {};
            }
            createOscillator() {
                return mockOsc;
            }
            createGain() {
                return mockGain;
            }
            resume() {}
        };

        soundEffects.ctx = null;
        soundEffects.playNotification();
        expect(mockOsc.start).toHaveBeenCalled();

        soundEffects.playReaction();
        expect(mockOsc.type).toBe('triangle');

        soundEffects.playSuccess();
        expect(mockOsc.stop).toHaveBeenCalled();
    });
});
