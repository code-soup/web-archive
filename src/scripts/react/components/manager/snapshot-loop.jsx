import React, { useEffect, useState } from 'react';

const formatArchiveStatus = (status) => {
	switch (status) {
		case 'publish':
			return 'Published';
		case 'pending':
			return 'Queued';
		default:
			return status || '—';
	}
};

const SnapshotLoopItem = ({ snapshots, onSnapshotSelect }) => {
	const [posts, setPosts] = useState([]);

	useEffect(() => {
		if ('posts' in snapshots) {
			setPosts(snapshots.posts);
		}
	}, [snapshots]);

	if (posts.length === 0) {
		return (
			<tbody>
				<tr>
					<td colSpan='7'>No items found</td>
				</tr>
			</tbody>
		);
	}

	const viewSnapshot = (event) => {
		const snapshotId = parseInt(
			event.target.getAttribute('data-snapshot-id'),
			10
		);
		const snapshot = posts.find((entry) => entry.id === snapshotId);
		onSnapshotSelect(snapshot);
	};

	return (
		<tbody>
			{posts.map((item) => {
				if (null === item.post) return null;

				const canView =
					item.status === 'publish' && Boolean(item.url);

				return (
					<tr key={item.id}>
						<td>{item.post.post_modified}</td>
						<td>{item.post.post_title}</td>
						<td>
							<a
								href={item.post.permalink}
								className='item-permalink'
							>
								{item.post.permalink}
							</a>
						</td>
						<td>{formatArchiveStatus(item.status)}</td>
						<td>
							{item.post.old_status} → {item.post.new_status}
						</td>
						<td>{item.user?.display_name || '—'}</td>
						<td>
							<button
								type='button'
								className='button button-primary'
								data-snapshot-id={item.id}
								onClick={viewSnapshot}
								disabled={!canView}
								title={
									canView
										? 'View HTML archive'
										: 'HTML archive not ready'
								}
							>
								View
							</button>
						</td>
					</tr>
				);
			})}
		</tbody>
	);
};

export default SnapshotLoopItem;