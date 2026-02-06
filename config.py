import os

class Config:
    SECRET_KEY = os.environ.get('SECRET_KEY') or 'your-secret-key'
    SQLALCHEMY_DATABASE_URI = 'mysql+mysqlconnector://username:password@localhost/finance_tracker'
    SQLALCHEMY_TRACK_MODIFICATIONS = False