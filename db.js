const { MongoClient } = require('mongodb');

const MONGODB_URI = process.env.MONGODB_URI || 'mongodb://127.0.0.1:27017';
const DB_NAME = process.env.DB_NAME || 'student_attendance';

let clientPromise = global._mongoClientPromise || null;
let initializedPromise = global._mongoInitializedPromise || null;

function getClientPromise() {
  if (!clientPromise) {
    const client = new MongoClient(MONGODB_URI);
    clientPromise = client.connect();
    global._mongoClientPromise = clientPromise;
  }
  return clientPromise;
}

async function connectDb() {
  const client = await getClientPromise();
  const database = client.db(DB_NAME);

  if (!initializedPromise) {
    initializedPromise = (async () => {
      await ensureIndexes(database);
      await seedSampleStudents(database);
    })().catch((err) => {
      initializedPromise = null;
      global._mongoInitializedPromise = null;
      throw err;
    });
    global._mongoInitializedPromise = initializedPromise;
  }

  await initializedPromise;
  return database;
}

function getDb() {
  throw new Error('Use await connectDb() to obtain database instance.');
}

async function ensureIndexes(db) {
  await db.collection('admins').createIndex({ username: 1 }, { unique: true });
  await db.collection('students').createIndex({ student_id: 1 }, { unique: true });
  await db.collection('students').createIndex({ full_name: 1 });
  await db.collection('attendance').createIndex({ scanned_at: -1 });
  await db.collection('attendance').createIndex({ student_id: 1, scanned_at: -1 });
}

async function seedSampleStudents(db) {
  const count = await db.collection('students').countDocuments();
  if (count > 0) return;

  const now = new Date();
  await db.collection('students').insertMany([
    {
      student_id: 'STU001',
      full_name: 'Rahul Kumar',
      department: 'CSE',
      class_name: 'BCA 1st Year',
      email: 'rahul@example.com',
      created_at: now
    },
    {
      student_id: 'STU002',
      full_name: 'Amit Das',
      department: 'CSE',
      class_name: 'BCA 1st Year',
      email: 'amit@example.com',
      created_at: now
    },
    {
      student_id: 'STU003',
      full_name: 'Neha Singh',
      department: 'IT',
      class_name: 'BCA 2nd Year',
      email: 'neha@example.com',
      created_at: now
    }
  ]);
}

async function getNextSequence(name) {
  const db = await connectDb();
  const result = await db.collection('counters').findOneAndUpdate(
    { _id: name },
    { $inc: { seq: 1 } },
    { upsert: true, returnDocument: 'after' }
  );
  return result.seq;
}

module.exports = {
  connectDb,
  getClientPromise,
  getDb,
  getNextSequence,
  MONGODB_URI,
  DB_NAME
};
