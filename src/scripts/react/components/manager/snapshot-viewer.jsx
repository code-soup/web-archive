import React from 'react';

const SnapshotViewer = ({ snapshot, onSnapshotSelect }) => {
	const hideViewer = (event) => {
		event.preventDefault();
		onSnapshotSelect(null);
	};

	const hasArchive =
		snapshot?.status === 'publish' && Boolean(snapshot?.url);

	return (
		<div id='snapshot-viewer'>
			<div id='nav-bar'>
				<button type='button' className='close' onClick={hideViewer}>
					<span>&times;</span>
				</button>
			</div>
			<div id='iframe-wrap'>
				{hasArchive ? (
					<iframe title='Snapshot preview' src={snapshot.url}></iframe>
				) : (
					<p className='wa-pico pico'>
						HTML archive is not available for this snapshot yet.
					</p>
				)}
			</div>
		</div>
	);
};

export default SnapshotViewer;