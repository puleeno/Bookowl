export async function fetchFeed(limit = 10) {
  const query = `
    query Feed($limit: Int) {
      feed(limit: $limit) {
        id
        content
        timeAgo
        author {
          name
          avatar
          verified
          badge
        }
        stats {
          likes
          commentsCount
          shares
          isLiked
          isSaved
        }
        bookCard {
          title
          author
          price
          image
        }
      }
    }
  `;
  const res = await fetch('/graphql', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ query, variables: { limit } }),
  });
  const json = await res.json();
  return json.data?.feed || [];
}
