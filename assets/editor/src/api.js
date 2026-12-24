/** JSON request to the admin. An expired session answers with the login page: that is an error. */
export const request = async (url, init) => {
  const response = await fetch(url, init);
  const body = await response.json().catch(() => null);
  if (!response.ok || !body) {
    const error = new Error(body?.error || '');
    error.status = response.status;
    throw error;
  }
  return body;
};
