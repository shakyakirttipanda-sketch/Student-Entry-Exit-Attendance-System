const crypto = require('crypto');
const path = require('path');
const express = require('express');
const session = require('express-session');
const { MongoStore } = require('connect-mongo');
const bcrypt = require('bcryptjs');
const { connectDb, getClientPromise, getNextSequence, DB_NAME } = require('./db');

const app = express();
const PORT = process.env.PORT || 3000;

app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

app.use('/assets', express.static(path.join(__dirname, 'assets')));
app.use(express.urlencoded({ extended: true }));
app.use(express.json());
app.use(
  session({
    secret: process.env.SESSION_SECRET || 'student-attendance-mongodb-secret-2026',
    resave: false,
    saveUninitialized: false,
    store: MongoStore.create({
      clientPromise: getClientPromise(),
      dbName: DB_NAME,
      collectionName: 'sessions',
      ttl: 60 * 60 * 12 // 12 hours
    }),
    cookie: {
      httpOnly: true,
      sameSite: 'lax',
      secure: 'auto',
      maxAge: 1000 * 60 * 60 * 12 // 12 hours
    }
  })
);

function formatDateTime(date) {
  if (!date) return '';
  const d = new Date(date);
  const pad = (n) => String(n).padStart(2, '0');
  return (
    d.getFullYear() +
    '-' +
    pad(d.getMonth() + 1) +
    '-' +
    pad(d.getDate()) +
    ' ' +
    pad(d.getHours()) +
    ':' +
    pad(d.getMinutes()) +
    ':' +
    pad(d.getSeconds())
  );
}

function getLocalDateString(date = new Date()) {
  const pad = (n) => String(n).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

function getMonthStartString(date = new Date()) {
  const pad = (n) => String(n).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-01`;
}

function escapeRegex(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function setFlash(req, type, message) {
  req.session.flash = { type, message };
}

function getCsrfToken(req) {
  if (!req.session.csrfToken) {
    req.session.csrfToken = crypto.randomBytes(32).toString('hex');
  }
  return req.session.csrfToken;
}

function verifyCsrf(req, res, next) {
  const token = req.body?.csrf_token || req.headers['x-csrf-token'] || '';
  const sessionToken = getCsrfToken(req);
  if (
    typeof token !== 'string' ||
    token.length !== sessionToken.length ||
    !crypto.timingSafeEqual(Buffer.from(token), Buffer.from(sessionToken))
  ) {
    if (req.path.startsWith('/api')) {
      return res.status(419).json({ message: 'Invalid or expired form token. Refresh the page and try again.' });
    }
    return res.status(419).send('Invalid or expired form token. Refresh the page and try again.');
  }
  next();
}

function requireLogin(req, res, next) {
  if (!req.session.adminId) {
    if (req.path.startsWith('/api')) {
      return res.status(401).json({ message: 'Authentication required. Please log in again.' });
    }
    return res.redirect('/login');
  }
  next();
}

app.use((req, res, next) => {
  res.locals.csrfToken = getCsrfToken(req);
  res.locals.flash = req.session.flash || null;
  delete req.session.flash;
  res.locals.adminUsername = req.session.adminUsername || 'Admin';
  res.locals.currentPath = req.path;
  res.locals.formatDateTime = formatDateTime;
  next();
});

// Root redirect
app.get(['/', '/index.php'], async (req, res, next) => {
  try {
    if (req.session.adminId) {
      return res.redirect('/dashboard');
    }
    const db = await connectDb();
    const adminCount = await db.collection('admins').countDocuments();
    return res.redirect(adminCount === 0 ? '/install' : '/login');
  } catch (err) {
    next(err);
  }
});

// First-run admin setup
app.get(['/install', '/install.php'], async (req, res, next) => {
  try {
    const db = await connectDb();
    const count = await db.collection('admins').countDocuments();
    if (count > 0) return res.redirect('/login');
    res.render('install', { message: '' });
  } catch (err) {
    next(err);
  }
});

app.post(['/install', '/install.php'], verifyCsrf, async (req, res, next) => {
  try {
    const db = await connectDb();
    const count = await db.collection('admins').countDocuments();
    if (count > 0) return res.redirect('/login');

    const username = String(req.body.username || '').trim();
    const password = String(req.body.password || '');

    if (!/^[A-Za-z0-9_.-]{3,60}$/.test(username)) {
      return res.render('install', {
        message: 'Username must be 3–60 characters and use letters, numbers, dot, underscore or hyphen.'
      });
    }
    if (password.length < 10) {
      return res.render('install', {
        message: 'Choose a password with at least 10 characters.'
      });
    }

    const passwordHash = await bcrypt.hash(password, 10);
    await db.collection('admins').insertOne({
      username,
      password_hash: passwordHash,
      created_at: new Date()
    });

    setFlash(req, 'success', 'Administrator account created. Please log in.');
    res.redirect('/login');
  } catch (err) {
    next(err);
  }
});

// Login / Logout
app.get(['/login', '/login.php'], async (req, res, next) => {
  try {
    if (req.session.adminId) return res.redirect('/dashboard');
    const db = await connectDb();
    const adminCount = await db.collection('admins').countDocuments();
    res.render('login', { error: '', adminCount });
  } catch (err) {
    next(err);
  }
});

app.post(['/login', '/login.php'], verifyCsrf, async (req, res, next) => {
  try {
    const db = await connectDb();
    const adminCount = await db.collection('admins').countDocuments();
    const username = String(req.body.username || '').trim();
    const password = String(req.body.password || '');

    const admin = await db.collection('admins').findOne({ username });
    if (admin && (await bcrypt.compare(password, admin.password_hash))) {
      const flash = req.session.flash;
      return req.session.regenerate((err) => {
        if (err) return next(err);
        req.session.adminId = admin._id.toString();
        req.session.adminUsername = admin.username;
        req.session.csrfToken = crypto.randomBytes(32).toString('hex');
        if (flash) req.session.flash = flash;
        res.redirect('/dashboard');
      });
    }

    res.render('login', {
      error: 'Incorrect username or password.',
      adminCount
    });
  } catch (err) {
    next(err);
  }
});

app.get(['/logout', '/logout.php'], (req, res) => {
  req.session.destroy(() => {
    res.clearCookie('connect.sid');
    res.redirect('/login');
  });
});

// Dashboard
app.get(['/dashboard', '/dashboard.php'], requireLogin, async (req, res, next) => {
  try {
    const db = await connectDb();
    const startOfDay = new Date();
    startOfDay.setHours(0, 0, 0, 0);
    const endOfDay = new Date();
    endOfDay.setHours(23, 59, 59, 999);

    const [totalStudents, todayScans, todayEntries, todayExits, insideAgg, recent] = await Promise.all([
      db.collection('students').countDocuments(),
      db.collection('attendance').countDocuments({ scanned_at: { $gte: startOfDay, $lte: endOfDay } }),
      db.collection('attendance').countDocuments({ scanned_at: { $gte: startOfDay, $lte: endOfDay }, status: 'ENTRY' }),
      db.collection('attendance').countDocuments({ scanned_at: { $gte: startOfDay, $lte: endOfDay }, status: 'EXIT' }),
      db
        .collection('attendance')
        .aggregate([
          { $sort: { scanned_at: 1, record_no: 1 } },
          { $group: { _id: '$student_id', lastStatus: { $last: '$status' } } },
          { $match: { lastStatus: 'ENTRY' } },
          { $count: 'count' }
        ])
        .toArray(),
      db
        .collection('attendance')
        .aggregate([
          { $sort: { scanned_at: -1, record_no: -1 } },
          { $limit: 8 },
          {
            $lookup: {
              from: 'students',
              localField: 'student_id',
              foreignField: 'student_id',
              as: 'student'
            }
          },
          { $unwind: { path: '$student', preserveNullAndEmptyArrays: true } },
          {
            $project: {
              student_id: 1,
              status: 1,
              scanned_at: 1,
              full_name: { $ifNull: ['$student.full_name', 'Unknown'] },
              department: { $ifNull: ['$student.department', '—'] }
            }
          }
        ])
        .toArray()
    ]);

    const currentlyInside = insideAgg[0]?.count || 0;

    res.render('dashboard', {
      pageTitle: 'Dashboard',
      stats: {
        totalStudents,
        todayScans,
        todayEntries,
        todayExits,
        currentlyInside
      },
      recent
    });
  } catch (err) {
    next(err);
  }
});

// Students Directory
app.get(['/students', '/students.php'], requireLogin, async (req, res, next) => {
  try {
    const db = await connectDb();
    const q = String(req.query.q || '').trim();
    const filter = {};
    if (q !== '') {
      const regex = new RegExp(escapeRegex(q), 'i');
      filter.$or = [
        { student_id: regex },
        { full_name: regex },
        { department: regex },
        { class_name: regex }
      ];
    }

    const [students, statusAgg] = await Promise.all([
      db.collection('students').find(filter).sort({ full_name: 1 }).toArray(),
      db
        .collection('attendance')
        .aggregate([
          { $sort: { scanned_at: 1, record_no: 1 } },
          { $group: { _id: '$student_id', lastStatus: { $last: '$status' }, lastScannedAt: { $last: '$scanned_at' } } }
        ])
        .toArray()
    ]);

    const statusMap = new Map(statusAgg.map((item) => [item._id, item]));
    const enrichedStudents = students.map((s) => {
      const st = statusMap.get(s.student_id);
      return {
        ...s,
        current_status: st ? (st.lastStatus === 'ENTRY' ? 'INSIDE' : 'OUTSIDE') : 'NOT SCANNED',
        last_scanned_at: st ? st.lastScannedAt : null
      };
    });

    res.render('students', {
      pageTitle: 'Students',
      students: enrichedStudents,
      q
    });
  } catch (err) {
    next(err);
  }
});

app.post(['/students', '/students.php'], requireLogin, verifyCsrf, async (req, res, next) => {
  try {
    const db = await connectDb();
    const action = String(req.body.action || '');

    if (action === 'add') {
      const sid = String(req.body.student_id || '').trim().toUpperCase();
      const fullName = String(req.body.full_name || '').trim();
      const department = String(req.body.department || '').trim();
      const className = String(req.body.class_name || '').trim();
      const email = String(req.body.email || '').trim();

      if (!sid || !fullName || !department) {
        setFlash(req, 'error', 'Student ID, name and department are required.');
      } else {
        try {
          await db.collection('students').insertOne({
            student_id: sid,
            full_name: fullName,
            department,
            class_name: className || null,
            email: email || null,
            created_at: new Date()
          });
          setFlash(req, 'success', 'Student added successfully. Their QR code is available in the student list.');
        } catch (err) {
          if (err.code === 11000) {
            setFlash(req, 'error', 'That Student ID already exists.');
          } else {
            throw err;
          }
        }
      }
    } else if (action === 'edit') {
      const sid = String(req.body.student_id || '').trim().toUpperCase();
      const fullName = String(req.body.full_name || '').trim();
      const department = String(req.body.department || '').trim();
      const className = String(req.body.class_name || '').trim();
      const email = String(req.body.email || '').trim();

      if (!sid || !fullName || !department) {
        setFlash(req, 'error', 'Student ID, name and department are required.');
      } else {
        const result = await db.collection('students').updateOne(
          { student_id: sid },
          {
            $set: {
              full_name: fullName,
              department,
              class_name: className || null,
              email: email || null,
              updated_at: new Date()
            }
          }
        );
        if (result.matchedCount === 0) {
          setFlash(req, 'error', 'Student not found.');
        } else {
          setFlash(req, 'success', `Updated student ${sid} (${fullName}).`);
        }
      }
    } else if (action === 'delete') {
      const sid = String(req.body.student_id || '').trim().toUpperCase();
      const historyCount = await db.collection('attendance').countDocuments({ student_id: sid });
      if (historyCount > 0) {
        setFlash(req, 'error', 'This student has attendance history and cannot be deleted. Keep the record for audit purposes.');
      } else {
        await db.collection('students').deleteOne({ student_id: sid });
        setFlash(req, 'success', 'Student deleted.');
      }
    }

    res.redirect('/students');
  } catch (err) {
    next(err);
  }
});

// QR Scanner page
app.get(['/scanner', '/scanner.php'], requireLogin, (req, res) => {
  res.render('scanner', { pageTitle: 'QR Scanner' });
});

// API: Lookup student
app.get(['/api/student', '/api_student.php'], requireLogin, async (req, res, next) => {
  try {
    const db = await connectDb();
    const id = String(req.query.id || '').trim().toUpperCase();
    if (!id) {
      return res.status(400).json({ message: 'Student ID is required.' });
    }

    const student = await db.collection('students').findOne(
      { student_id: id },
      { projection: { _id: 0, student_id: 1, full_name: 1, department: 1, class_name: 1 } }
    );
    if (!student) {
      return res.status(404).json({ message: `No student found for ID ${id}.` });
    }

    const lastRecord = await db
      .collection('attendance')
      .find({ student_id: id })
      .sort({ scanned_at: -1, record_no: -1 })
      .limit(1)
      .toArray();

    const lastStatus = lastRecord[0]?.status || null;
    const suggestedAction = lastStatus === 'ENTRY' ? 'EXIT' : 'ENTRY';

    res.json({
      student,
      last_status: lastStatus,
      suggested_action: suggestedAction
    });
  } catch (err) {
    next(err);
  }
});

// API: Record attendance
app.post(['/api/attendance', '/api_attendance.php'], requireLogin, verifyCsrf, async (req, res, next) => {
  try {
    const db = await connectDb();
    const sid = String(req.body.student_id || '').trim().toUpperCase();
    const status = String(req.body.status || '').trim().toUpperCase();

    if (!sid || !['ENTRY', 'EXIT'].includes(status)) {
      return res.status(400).json({ message: 'Valid student ID and ENTRY/EXIT status are required.' });
    }

    const student = await db.collection('students').findOne({ student_id: sid });
    if (!student) {
      return res.status(404).json({ message: 'Student ID not found.' });
    }

    const lastRecords = await db
      .collection('attendance')
      .find({ student_id: sid })
      .sort({ scanned_at: -1, record_no: -1 })
      .limit(1)
      .toArray();

    const last = lastRecords[0];
    if (!last && status === 'EXIT') {
      return res.status(409).json({ message: 'This student has no ENTRY record yet. Record ENTRY first.' });
    }
    if (last && last.status === status) {
      const nextExpected = status === 'ENTRY' ? 'EXIT' : 'ENTRY';
      return res.status(409).json({
        message: `Last recorded status is already ${status}. Record ${nextExpected} first.`
      });
    }

    const now = new Date();
    const recordNo = await getNextSequence('attendance_id');

    await db.collection('attendance').insertOne({
      record_no: recordNo,
      student_id: sid,
      status,
      scanned_at: now,
      scanned_by: req.session.adminUsername || 'Admin'
    });

    res.json({
      message: `${sid} ${status} recorded successfully.`,
      scanned_at: formatDateTime(now),
      status
    });
  } catch (err) {
    next(err);
  }
});

// Helper for attendance queries
async function queryAttendanceRecords({ from, to, statusFilter, q, sortAsc = false }) {
  const db = await connectDb();
  const fromDate = new Date(`${from}T00:00:00.000`);
  const toDate = new Date(`${to}T23:59:59.999`);

  const matchStage = {
    scanned_at: {
      $gte: isNaN(fromDate.getTime()) ? new Date(0) : fromDate,
      $lte: isNaN(toDate.getTime()) ? new Date() : toDate
    }
  };
  if (statusFilter === 'ENTRY' || statusFilter === 'EXIT') {
    matchStage.status = statusFilter;
  }

  const pipeline = [
    { $match: matchStage },
    {
      $lookup: {
        from: 'students',
        localField: 'student_id',
        foreignField: 'student_id',
        as: 'student'
      }
    },
    { $unwind: { path: '$student', preserveNullAndEmptyArrays: true } },
    {
      $project: {
        id: { $ifNull: ['$record_no', '$_id'] },
        student_id: 1,
        full_name: { $ifNull: ['$student.full_name', 'Unknown'] },
        department: { $ifNull: ['$student.department', '—'] },
        status: 1,
        scanned_at: 1,
        username: { $ifNull: ['$scanned_by', '—'] }
      }
    }
  ];

  if (q) {
    const regex = new RegExp(escapeRegex(q), 'i');
    pipeline.push({
      $match: {
        $or: [{ student_id: regex }, { full_name: regex }, { department: regex }]
      }
    });
  }

  const dir = sortAsc ? 1 : -1;
  pipeline.push({ $sort: { scanned_at: dir, id: dir } });

  return db.collection('attendance').aggregate(pipeline).toArray();
}

// Attendance Logs
app.get(['/attendance', '/attendance.php'], requireLogin, async (req, res, next) => {
  try {
    const from = String(req.query.from || getMonthStartString());
    const to = String(req.query.to || getLocalDateString());
    const statusFilter = String(req.query.status || 'ALL').toUpperCase();
    const q = String(req.query.q || '').trim();

    const records = await queryAttendanceRecords({ from, to, statusFilter, q, sortAsc: false });

    res.render('attendance', {
      pageTitle: 'Attendance Logs',
      from,
      to,
      statusFilter,
      q,
      records
    });
  } catch (err) {
    next(err);
  }
});

// Excel-compatible CSV Export
app.get(['/export', '/export.php'], requireLogin, async (req, res, next) => {
  try {
    const from = String(req.query.from || getMonthStartString());
    const to = String(req.query.to || getLocalDateString());
    const statusFilter = String(req.query.status || 'ALL').toUpperCase();
    const q = String(req.query.q || '').trim();

    const records = await queryAttendanceRecords({ from, to, statusFilter, q, sortAsc: true });
    const filename = `student_attendance_${from}_to_${to}.csv`;

    const csvEscape = (val) => {
      const str = String(val ?? '');
      if (/[",\r\n]/.test(str)) {
        return `"${str.replace(/"/g, '""')}"`;
      }
      return str;
    };

    const lines = [
      ['Record ID', 'Student ID', 'Student Name', 'Department', 'Attendance Status', 'Date & Time', 'Recorded By'].map(csvEscape).join(',')
    ];

    for (const r of records) {
      lines.push(
        [
          r.id,
          r.student_id,
          r.full_name,
          r.department,
          r.status,
          formatDateTime(r.scanned_at),
          r.username === '—' ? '' : r.username
        ]
          .map(csvEscape)
          .join(',')
      );
    }

    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', `attachment; filename="${filename}"`);
    res.setHeader('Pragma', 'no-cache');
    res.setHeader('Expires', '0');
    res.send('\uFEFF' + lines.join('\r\n'));
  } catch (err) {
    next(err);
  }
});

// Error handler
app.use((err, req, res, next) => {
  console.error(err);
  if (req.path.startsWith('/api')) {
    return res.status(500).json({ message: 'Server error. Check the MongoDB connection.' });
  }
  res.status(500).send('Internal Server Error: ' + err.message);
});

if (require.main === module) {
  connectDb()
    .then(() => {
      app.listen(PORT, () => {
        console.log(`Student Attendance System running at http://localhost:${PORT}`);
      });
    })
    .catch((err) => {
      console.error('Failed to connect to MongoDB:', err);
      process.exit(1);
    });
}

module.exports = app;
