import React, { useCallback, useEffect, useState } from 'react';
import SnapshotLoopItem from './snapshot-loop';
import SnapshotViewer from './snapshot-viewer';
import SnapshotSearch from './search';
import SnapshotPager from './pager';
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

const fetchSnapshots = (queryParams = {}) => {
	apiFetch.use(apiFetch.createRootURLMiddleware(window.WebArchive.root));

	const path = Object.keys(queryParams).length
		? addQueryArgs('/web-archive/v1/snapshots', queryParams)
		: '/web-archive/v1/snapshots';

	return apiFetch({
		path: path,
		method: 'GET',
		credentials: 'same-origin',
		headers: {
			'Content-Type': 'application/json',
			Accept: 'application/json',
			'X-WP-Nonce': window.WebArchive.nonce,
		},
	});
};

const WebArchiveManager = () => {
	const [items, setItems] = useState([]);
	const [selectedSnapshot, setSelectedSnapshot] = useState(null);
	const [args, setArgs] = useState({
		page: 1,
		per_page: 15,
		search: '',
		status: 'pending',
	});

	const updateSnapshots = useCallback(() => {
		fetchSnapshots(args).then((res) => {
			setItems(res);
		});
	}, [args]);

	useEffect(() => {
		updateSnapshots();
	}, [updateSnapshots]);

	const handleViewSnapshot = (snapshot) => {
		setSelectedSnapshot(snapshot);
	};

	const handleSearch = (searchString) => {
		setArgs({ ...args, search: searchString, page: 1 });
	};

	const handlePageSelect = (pageNumber) => {
		setArgs({ ...args, page: pageNumber });
	};

	const handleStatusFilter = (event) => {
		setArgs({ ...args, status: event.target.value, page: 1 });
	};

	return (
		<div className='wrap wa-pico pico'>
			<header>
				<h1>Web Archive Manager</h1>
				<p>Review capture queue and published HTML archives.</p>
			</header>
			<div className='wa-manager-toolbar'>
				<SnapshotSearch onSearch={handleSearch} />
				<label htmlFor='wa-status-filter'>
					Archive status
					<select
						id='wa-status-filter'
						value={args.status}
						onChange={handleStatusFilter}
					>
						<option value='pending'>Queued (pending)</option>
						<option value='publish'>Published</option>
						<option value='any'>All</option>
					</select>
				</label>
			</div>
			<table className='wp-list-table widefat striped table-view-list posts'>
				<thead>
					<tr>
						<th>Modified</th>
						<th>Page Title</th>
						<th>Page URL</th>
						<th>Archive</th>
						<th>Change</th>
						<th>Modified by</th>
						<th>Actions</th>
					</tr>
				</thead>
				<SnapshotLoopItem
					snapshots={items}
					onSnapshotSelect={handleViewSnapshot}
				/>
			</table>

			<SnapshotPager
				args={args}
				snapshots={items}
				onPageSelect={handlePageSelect}
			/>

			{selectedSnapshot !== null && (
				<SnapshotViewer
					snapshot={selectedSnapshot}
					onSnapshotSelect={handleViewSnapshot}
				/>
			)}
		</div>
	);
};

export default WebArchiveManager;