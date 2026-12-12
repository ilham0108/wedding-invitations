// The still cover on template cards (TemplateCardController, layouts.invitation with $static) runs no
// invitation script: no motion, music or animation. Photo frames are the exception, since without
// photo-frame.js a photo shows as a plain rectangle behind a shaped frame and a second photo never appears.
import { setupPhotoFrames } from './photo-frame';

setupPhotoFrames();
