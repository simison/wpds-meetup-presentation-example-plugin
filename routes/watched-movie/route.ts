import { previewRoute } from '../../src/movie-route';
import { preloadSettings } from '../../src/settings';

export const route = previewRoute( preloadSettings );
