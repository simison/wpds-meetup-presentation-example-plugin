import { POST_TYPE } from '../../src/constants';
import { loadEntityView } from '../../src/entity-view';
import { previewRoute } from '../../src/movie-route';

export const route = previewRoute( () => {
	loadEntityView( 'postType', POST_TYPE );
} );
