import app from 'flarum/forum/app';
import applyStream from './stream';
import applyDialog from './dialog';

export { default as extend } from './extend';

app.initializers.add('ernestdefoe-mayfly', () => {
  applyStream();
  applyDialog();
});
