import { extend, override } from 'flarum/common/extend';

/*
 * flarum/messages' conversation components live in a chunk that loads later. Core's extend() and
 * override() take them by module path and apply once the chunk is in; their typings only describe the
 * object form, hence these two typed wrappers.
 */

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type Method = (this: any, ...args: any[]) => any;

export function extendLazy(path: string, method: string, callback: Method): void {
  extend(path as unknown as Record<string, Method>, method, callback);
}

export function overrideLazy(path: string, method: string, callback: Method): void {
  override(path as unknown as Record<string, Method>, method, callback);
}
