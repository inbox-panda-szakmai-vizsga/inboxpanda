
// 1. Operator inbox: tickets waiting for an operator reply, most urgent first, with the customer's e-mail address.
// tickets
[
    { $match: { workspace_id: ObjectId('6b1864cbe4d2feeea25799bb'), status: { $in: ['open', 'customer-reply'] } } },
    { $sort: { priority: -1, last_message_at: -1 } },
    { $limit: 10 },
    { $lookup: { from: 'customers', localField: 'customer_id', foreignField: '_id', as: 'customer' } },
    { $project: { subject: 1, status: 1, priority: 1, customer: { $first: '$customer.email' } } },
],


// 2. Customer portal: the tickets of one customer.
// customers
[
    { $match: { workspace_id: ObjectId('6b1864cbe4d2feeea25799bb'), email: 'nora.olah@freemail.hu' } },
    { $lookup: { from: 'tickets', localField: '_id', foreignField: 'customer_id', as: 'tickets' } },
    { $project: { _id: 0, email: 1, 'tickets.subject': 1, 'tickets.status': 1 } },
],


// 3. Customer portal: the messages of one ticket, without the internal notes.
// tickets
[
    { $match: { _id: ObjectId('6b1864cbe4d2feeea2579a62'), workspace_id: ObjectId('6b1864cbe4d2feeea25799bb') } },
    { $unwind: '$messages' },
    { $match: { 'messages.message_type': 'public' } },
    { $project: { _id: 0, from: '$messages.sender_type', content: '$messages.content' } },
],


// 4. Dashboard: number of tickets per status.
// tickets
[
    { $match: { workspace_id: ObjectId('6b1864cbe4d2feeea25799bb') } },
    { $group: { _id: '$status', count: { $sum: 1 } } },
    { $sort: { count: -1 } },
],


// 5. Dashboard: number of tickets per category.
// tickets
[
    { $match: { workspace_id: ObjectId('6b1864cbe4d2feeea25799bb') } },
    { $group: { _id: '$category_id', count: { $sum: 1 } } },
    { $lookup: { from: 'ticket_categories', localField: '_id', foreignField: '_id', as: 'category' } },
    { $project: { _id: 0, category: { $first: '$category.pretty_name' }, count: 1 } },
    { $sort: { count: -1 } },
],


// 6. Team workload: unresolved tickets per operator.
// tickets
[
    { $match: { workspace_id: ObjectId('6b1864cbe4d2feeea25799bb'), status: { $ne: 'closed' }, assigned_user_id: { $ne: null } } },
    { $group: { _id: '$assigned_user_id', tickets: { $sum: 1 } } },
    { $lookup: { from: 'users', localField: '_id', foreignField: '_id', as: 'user' } },
    { $project: { _id: 0, operator: { $first: '$user.name' }, tickets: 1 } },
    { $sort: { tickets: -1 } },
],


// 7. Background job: "guest" chats without a reply for 5 minutes, which should ask the customer for an e-mail address (all workspaces).
// chats
[
    { $match: { status: { $ne: 'closed' }, customer_id: null, created_at: { $lte: new Date(Date.now() - 5 * 60 * 1000) }, 'messages.sender_type': { $nin: ['operator', 'system'] } } },
    { $project: { workspace_id: 1, created_at: 1 } },
]
