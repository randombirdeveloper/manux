export async function fetchLeaderboardData(baseUrl, period, sort) {
  const url = `${baseUrl}?period=${encodeURIComponent(period)}&sort=${encodeURIComponent(sort)}&ajax=1`;
  const response = await fetch(url, {
    headers: {
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
    },
  });

  if (!response.ok) {
    throw new Error('HTTP ' + response.status);
  }

  const data = await response.json();
  if (data.success && Array.isArray(data.leaderboard)) {
    return data.leaderboard;
  }
  return [];
}
