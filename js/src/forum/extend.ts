import Extend from 'flarum/common/extenders';
import Expiry from './models/Expiry';

export default [new Extend.Store().add('mayfly-expiries', Expiry)];
