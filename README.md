# Realtime Chat API

A realtime chat backend built with Laravel. Supports public and private rooms, real-time message broadcasting via WebSockets, presence channels, and unread message tracking per user.

---

## Tech Stack

- **PHP 8.2+**
- **Laravel 11**
- **Laravel Reverb** — WebSocket server (self-hosted)
- **Laravel Sanctum** — Token-based authentication
- **MySQL**
- **REST API**

---

## Features

### Authentication
Token-based authentication via Laravel Sanctum. Users receive a bearer token on login and pass it in every request via the `Authorization` header.

### Rooms
- Create public or private chat rooms
- List rooms with pagination
- Each room includes unread message count and last message for the current user

### Messages
- Send, edit, and delete messages in a room
- Cursor pagination for efficient loading of message history
- Reply-to support (planned)

### Realtime
All key actions broadcast events through Laravel Reverb:
- `MessageSent` — new message in a room
- `MessageUpdated` — message edited
- `MessageDeleted` — message removed

### Presence Channels
Track which users are currently active in a room using Laravel presence channels (`presence-rooms.{roomId}`).

### Unread Messages
Each user tracks the last read message per room via the `room_user` pivot table (`last_read_message_id`). Unread count is calculated dynamically per request.

### Authorization
All actions are protected by Laravel Policies:
- `RoomPolicy` — controls who can view, update, or delete a room based on pivot role (`owner`, `admin`, `member`)
- `MessagePolicy` — controls who can edit or delete a message

---

## Installation

```bash
git clone https://github.com/ILGcyril/chat-api
cd chat-api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan install:broadcasting
```

Configure your `.env` with database credentials and Reverb settings:

```env
DB_DATABASE=chat
DB_USERNAME=root
DB_PASSWORD=

REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
```

---

## Running

```bash
php artisan serve
php artisan reverb:start
php artisan queue:work
```

---

## API Endpoints

### Auth
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/register` | Register a new user |
| POST | `/api/login` | Login and receive token |
| POST | `/api/logout` | Revoke current token |
| GET | `/api/me` | Get authenticated user |

### Rooms
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/rooms` | List public rooms (paginated) |
| POST | `/api/rooms` | Create a room |
| GET | `/api/rooms/{room}` | Get a single room |
| PATCH | `/api/rooms/{room}` | Update a room |
| DELETE | `/api/rooms/{room}` | Delete a room |

### Messages
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/rooms/{room}/messages` | List messages (cursor paginated) |
| POST | `/api/rooms/{room}/messages` | Send a message |
| PATCH | `/api/messages/{message}` | Edit a message |
| DELETE | `/api/messages/{message}` | Delete a message |

All endpoints except `/register` and `/login` require:
```
Authorization: Bearer <token>
Accept: application/json
```

---

## Broadcast Events

| Event | Channel | Trigger |
|-------|---------|---------|
| `MessageSent` | `private-rooms.{roomId}` | New message sent |
| `MessageUpdated` | `private-rooms.{roomId}` | Message edited |
| `MessageDeleted` | `private-rooms.{roomId}` | Message deleted |

Presence channel for active users:
```
presence-rooms.{roomId}
```

---

## Database Schema

```
users           — id, name, email, password
rooms           — id, name, type (public/private)
room_user       — id, room_id, user_id, role (owner/admin/member), last_read_message_id
messages        — id, room_id, user_id, content
```

---

## Architecture

**Controllers** handle HTTP requests and return responses via API Resources.

**Resources** (`RoomResource`, `MessageResource`) format model data for API responses, keeping controllers clean.

**Policies** (`RoomPolicy`, `MessagePolicy`) centralize authorization logic based on user roles in the pivot table.

**Events** (`MessageSent`, `MessageUpdated`, `MessageDeleted`) broadcast realtime updates through Laravel Reverb to all connected clients.

**Cursor pagination** is used for messages to efficiently handle large histories without offset-based slowdowns.

---

## Possible Improvements

- File attachments
- Message reactions
- Typing indicators
- Push notifications
- Message search (fulltext)
- Rate limiting per user