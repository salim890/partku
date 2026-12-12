import './bootstrap';
import { initPopupsAndUI } from './modules/popups';
import { initTextScramble } from './modules/text-scramble';
import { initMotionEngine } from './modules/motion-engine';

document.addEventListener('DOMContentLoaded', () => {
    initPopupsAndUI();
    initTextScramble();
    initMotionEngine();
});
