// Livewire ships its own Alpine instance; importing both would start Alpine twice.
import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { registerMusicClip } from './music-clip';
import { registerNotifications } from './notifications';
import './preview-frame';
import './builder-preview';
import './cover-photo-drag';
import './marketing-demo';
import './onboarding';
import './preview-devices';

// Listeners must exist before Livewire starts so early events are not missed.
registerNotifications(Livewire);
registerMusicClip(Alpine);

Livewire.start();
