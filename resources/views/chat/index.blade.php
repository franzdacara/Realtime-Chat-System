<x-layouts.app :title="'Chat | Messenger Clone'">
    <main class="chat-page">
        <aside class="chat-sidebar">
            <div class="sidebar-head">
                <div>
                    <p class="sidebar-label">Logged in as</p>
                    <h2>{{ $currentUser->name }}</h2>
                    <p class="sidebar-email">{{ $currentUser->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn-ghost" type="submit">Logout</button>
                </form>
            </div>

            <div class="contact-title-row">
                <h3>People</h3>
                <span id="onlineHint">Auto-refreshing</span>
            </div>

            <div id="usersList" class="users-list"></div>
        </aside>

        <section class="chat-main">
            <header class="chat-topbar" id="chatTopbar">
                <div>
                    <p class="chat-top-label">Select a user</p>
                    <h3 id="activeContactName">No conversation selected</h3>
                </div>
                <p id="activeContactMeta"></p>
            </header>

            <div id="messagesBox" class="messages-box">
                <div class="empty-chat" id="emptyState">
                    <h4>Your Messenger Clone is ready</h4>
                    <p>Pick a user from the left panel and start chatting.</p>
                </div>
            </div>

            <form id="composer" class="composer" autocomplete="off">
                <input
                    type="text"
                    id="messageInput"
                    name="body"
                    maxlength="1000"
                    placeholder="Write a message..."
                    disabled
                >
                <button type="submit" id="sendButton" disabled>Send</button>
            </form>
        </section>
    </main>

    <script>
        const state = {
            users: [],
            selectedUserId: null,
            lastMessageId: 0,
            usersInterval: null,
            pollInterval: null,
        };

        const usersList = document.getElementById('usersList');
        const messagesBox = document.getElementById('messagesBox');
        const emptyState = document.getElementById('emptyState');
        const activeContactName = document.getElementById('activeContactName');
        const activeContactMeta = document.getElementById('activeContactMeta');
        const messageInput = document.getElementById('messageInput');
        const composer = document.getElementById('composer');
        const sendButton = document.getElementById('sendButton');

        function csrfToken() {
            const token = document.querySelector('meta[name="csrf-token"]');
            return token ? token.content : '';
        }

        async function api(path, options = {}) {
            const response = await fetch(path, {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    ...(options.headers || {}),
                },
            });

            if (!response.ok) {
                const fallback = { message: 'Request failed.' };
                const payload = await response.json().catch(() => fallback);
                throw new Error(payload.message || fallback.message);
            }

            return response.json();
        }

        function escapeHtml(text) {
            const temp = document.createElement('div');
            temp.textContent = text;
            return temp.innerHTML;
        }

        function formatTime(iso) {
            const date = new Date(iso);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        function sortUsers() {
            state.users.sort((a, b) => {
                const aTime = a.last_message_at ? new Date(a.last_message_at).getTime() : 0;
                const bTime = b.last_message_at ? new Date(b.last_message_at).getTime() : 0;
                return bTime - aTime;
            });
        }

        function renderUsers() {
            sortUsers();

            if (!state.users.length) {
                usersList.innerHTML = '<div class="users-empty">No other users found. Create another account in a different browser and start chatting.</div>';
                return;
            }

            usersList.innerHTML = state.users.map((user) => {
                const active = user.id === state.selectedUserId ? 'active' : '';
                const snippet = user.last_message ? escapeHtml(user.last_message) : 'No messages yet';
                const unread = user.unread_count > 0 ? `<span class="badge">${user.unread_count}</span>` : '';

                return `
                    <button class="user-row ${active}" data-user-id="${user.id}">
                        <div class="avatar">${escapeHtml(user.name.charAt(0).toUpperCase())}</div>
                        <div class="user-row-body">
                            <div class="user-row-top">
                                <strong>${escapeHtml(user.name)}</strong>
                                ${unread}
                            </div>
                            <p>${snippet}</p>
                        </div>
                    </button>
                `;
            }).join('');

            usersList.querySelectorAll('.user-row').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const userId = Number(btn.dataset.userId);
                    selectUser(userId);
                });
            });
        }

        function getSelectedUser() {
            return state.users.find((user) => user.id === state.selectedUserId) || null;
        }

        function appendMessageBubble(message) {
            const bubbleClass = message.is_own ? 'bubble own' : 'bubble';
            const bubble = document.createElement('div');
            bubble.className = bubbleClass;
            bubble.innerHTML = `
                <p>${escapeHtml(message.body)}</p>
                <span>${formatTime(message.created_at)}</span>
            `;
            messagesBox.appendChild(bubble);
            state.lastMessageId = Math.max(state.lastMessageId, message.id);
        }

        function renderMessages(messages, replace = false) {
            if (replace) {
                messagesBox.innerHTML = '';
                state.lastMessageId = 0;
            }

            if (replace && messages.length === 0) {
                messagesBox.innerHTML = '<div class="empty-chat"><h4>Start your first message</h4><p>Say hello and break the ice.</p></div>';
                return;
            }

            if (replace) {
                messages.forEach(appendMessageBubble);
            } else {
                messages.forEach(appendMessageBubble);
            }

            messagesBox.scrollTop = messagesBox.scrollHeight;
        }

        async function fetchUsers() {
            const payload = await api('/chat/users');
            state.users = payload.users || [];

            const selectedStillExists = state.users.some((user) => user.id === state.selectedUserId);
            if (state.selectedUserId && !selectedStillExists) {
                state.selectedUserId = null;
            }

            renderUsers();

            if (!state.selectedUserId && state.users.length) {
                selectUser(state.users[0].id);
            }
        }

        async function loadMessages(afterId = 0) {
            if (!state.selectedUserId) {
                return;
            }

            const query = afterId > 0 ? `?after_id=${afterId}` : '';
            const payload = await api(`/chat/messages/${state.selectedUserId}${query}`);

            if (afterId === 0) {
                renderMessages(payload.messages || [], true);
            } else if (payload.messages && payload.messages.length > 0) {
                renderMessages(payload.messages, false);
            }

            const selectedUser = getSelectedUser();
            if (selectedUser) {
                selectedUser.unread_count = 0;
                renderUsers();
            }
        }

        async function selectUser(userId) {
            if (state.selectedUserId === userId) {
                return;
            }

            state.selectedUserId = userId;
            const selectedUser = getSelectedUser();

            activeContactName.textContent = selectedUser ? selectedUser.name : 'No conversation selected';
            activeContactMeta.textContent = selectedUser ? selectedUser.email : '';

            messageInput.disabled = !selectedUser;
            sendButton.disabled = !selectedUser;

            renderUsers();
            await loadMessages(0);

            if (state.pollInterval) {
                clearInterval(state.pollInterval);
            }

            state.pollInterval = setInterval(() => {
                loadMessages(state.lastMessageId).catch(() => {});
            }, 2500);
        }

        composer.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!state.selectedUserId) {
                return;
            }

            const body = messageInput.value.trim();
            if (!body) {
                return;
            }

            sendButton.disabled = true;

            try {
                const payload = await api(`/chat/messages/${state.selectedUserId}`, {
                    method: 'POST',
                    body: JSON.stringify({ body }),
                });

                messageInput.value = '';
                renderMessages([payload.message], false);
                await fetchUsers();
            } catch (error) {
                alert(error.message);
            } finally {
                sendButton.disabled = false;
                messageInput.focus();
            }
        });

        fetchUsers().catch(() => {
            usersList.innerHTML = '<div class="users-empty">Failed to load users.</div>';
        });

        state.usersInterval = setInterval(() => {
            fetchUsers().catch(() => {});
        }, 5000);
    </script>
</x-layouts.app>
