import Model from 'flarum/common/Model';

/** An `mayfly-expiries` row: when the reader's copy of a disappearing message goes. Its id is the message's. */
export default class Expiry extends Model {
  endsAt() {
    return Model.attribute<string | null>('endsAt').call(this);
  }
}
