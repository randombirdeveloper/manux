import fs from 'fs';
import path from 'path';

const snapshotPath = path.resolve(__dirname, '../Fixtures/snapshots/url_snapshot.json');
let urlSnap = null;

function loadSnap() {
  if (!urlSnap) {
    urlSnap = JSON.parse(fs.readFileSync(snapshotPath, 'utf-8'));
  }
  return urlSnap;
}

export function route(name, params = {}, locale = 'en') {
  const snap = loadSnap();
  const entry = snap[name];
  if (!entry) {
    throw new Error(`Route "${name}" not found in url_snapshot.json`);
  }
  let url = entry[locale] || entry['en'] || Object.values(entry)[0];
  for (const [k, v] of Object.entries(params)) {
    url = url.replace(`{${k}}`, encodeURIComponent(String(v)));
  }
  if (url.includes('{slug}') && params.id !== undefined) {
    url = url.replace('{slug}', encodeURIComponent(String(params.id)));
  }
  if (url.includes('{id}') && params.slug !== undefined) {
    url = url.replace('{id}', encodeURIComponent(String(params.slug)));
  }
  return url;
}

export function routePath(name, params = {}, locale = 'en') {
  const full = route(name, params, locale);
  try {
    const u = new URL(full);
    return u.pathname + u.search + u.hash;
  } catch {
    return full;
  }
}

export function setupAppConfig(windowObj = window) {
  windowObj.__appConfig = windowObj.__appConfig || {};
  windowObj.__appConfig.routes = {
    login: routePath('login'),
    register: routePath('register'),
    home: routePath('forum.index'),
  };
  windowObj.__appConfig.api = {
    feedDiscover: routePath('api.v1.get.feed.discover'),
    feedEvents: routePath('api.v1.post.feed.events'),
    feedFeedback: routePath('api.v1.post.feed.feedback'),
    userFeedPreferences: routePath('api.v1.put.user.feed-preferences'),
    userFeedReset: routePath('api.v1.post.user.feed-preferences.reset-learning'),
    notifications: routePath('api.v1.get.notifications'),
    notificationsMarkAllRead: routePath('api.v1.post.notifications.mark_all_read'),
    socialPrivacy: routePath('api.v1.post.social.privacy'),
    socialBirthday: routePath('api.v1.post.social.birthday'),
    socialCover: routePath('api.v1.put.social.cover'),
    socialCoverUpload: routePath('api.v1.post.social.cover.upload'),
    socialAvatarUpload: routePath('api.v1.post.social.avatar.upload'),
    socialFollowTemplate: routePath('api.v1.post.social.follow', { id: ':id' }).replace('%3Aid', ':id'),
    socialUnfollowTemplate: routePath('api.v1.post.social.unfollow', { id: ':id' }).replace('%3Aid', ':id'),
    socialFriendRequestTemplate: routePath('api.v1.post.social.friend_request', { id: ':id' }).replace('%3Aid', ':id'),
    socialFriendAcceptTemplate: routePath('api.v1.post.social.friend_accept', { id: ':id' }).replace('%3Aid', ':id'),
    socialFriendRejectTemplate: routePath('api.v1.post.social.friend_reject', { id: ':id' }).replace('%3Aid', ':id'),
    socialFriendRemoveTemplate: routePath('api.v1.post.social.friend_remove', { id: ':id' }).replace('%3Aid', ':id'),
    searchInstant: routePath('api.v1.get.search.instant'),
    markdownPreview: routePath('api.v1.post.markdown.preview'),
    reports: routePath('api.v1.post.reports'),
    themePreferences: routePath('api.v1.put.user.theme.preferences'),
    threadBookmarkTemplate: routePath('api.v1.post.threads.thread_id.bookmark', { threadId: ':id' }).replace('%3Aid', ':id'),
    threadSubscribeTemplate: routePath('api.v1.post.threads.thread_id.subscribe', { threadId: ':id' }).replace('%3Aid', ':id'),
  };
}
