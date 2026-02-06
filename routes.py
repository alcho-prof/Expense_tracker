from flask import Blueprint, render_template, redirect, url_for, flash, request, send_file
from flask_login import login_user, logout_user, login_required, current_user
from models import db, User, Category, Transaction, Budget, EMI
from forms import RegistrationForm, LoginForm, TransactionForm
import pandas as pd
from reportlab.pdfgen import canvas
import io

bp = Blueprint('main', __name__)

@bp.route('/')
def index():
    return redirect(url_for('main.login'))

@bp.route('/register', methods=['GET', 'POST'])
def register():
    form = RegistrationForm()
    if form.validate_on_submit():
        user = User(username=form.username.data, email=form.email.data)
        user.set_password(form.password.data)
        db.session.add(user)
        db.session.commit()
        flash('Registration successful!')
        return redirect(url_for('main.login'))
    return render_template('register.html', form=form)

@bp.route('/login', methods=['GET', 'POST'])
def login():
    form = LoginForm()
    if form.validate_on_submit():
        user = User.query.filter_by(email=form.email.data).first()
        if user and user.check_password(form.password.data):
            login_user(user)
            return redirect(url_for('main.dashboard'))
        flash('Invalid credentials')
    return render_template('login.html', form=form)

@bp.route('/dashboard')
@login_required
def dashboard():
    # Fetch data for dashboard (e.g., total income/expense, budgets)
    total_income = db.session.query(db.func.sum(Transaction.amount)).filter_by(user_id=current_user.id, type='income').scalar() or 0
    total_expense = db.session.query(db.func.sum(Transaction.amount)).filter_by(user_id=current_user.id, type='expense').scalar() or 0
    # Add EMI contribution to expenses
    emi_total = db.session.query(db.func.sum(EMI.monthly_emi)).filter_by(user_id=current_user.id).scalar() or 0
    total_expense += emi_total
    # Budget alerts: Check if spent > 80% or >100%
    budgets = Budget.query.filter_by(user_id=current_user.id).all()
    alerts = []
    for b in budgets:
        spent = db.session.query(db.func.sum(Transaction.amount)).filter(Transaction.category_id == b.category_id, Transaction.type=='expense').scalar() or 0
        if spent >= 0.8 * b.monthly_budget:
            alerts.append(f"80% budget reached for {b.category.name}")
        if spent > b.monthly_budget:
            alerts.append(f"Budget exceeded for {b.category.name}")
    return render_template('dashboard.html', total_income=total_income, total_expense=total_expense, alerts=alerts)

@bp.route('/add_transaction', methods=['GET', 'POST'])
@login_required
def add_transaction():
    form = TransactionForm()
    form.category_id.choices = [(c.id, c.name) for c in Category.query.filter_by(user_id=current_user.id).all()]
    if form.validate_on_submit():
        trans = Transaction(user_id=current_user.id, category_id=form.category_id.data, amount=form.amount.data,
                            description=form.description.data, payment_mode=form.payment_mode.data,
                            date=form.date.data, type=form.type.data)
        db.session.add(trans)
        db.session.commit()
        flash('Transaction added!')
        return redirect(url_for('main.dashboard'))
    return render_template('add_transaction.html', form=form)

# Similar routes for edit/delete transactions, categories, budgets, EMIs (omitted for brevity; CRUD pattern)

@bp.route('/reports')
@login_required
def reports():
    # Monthly summary using advanced SQL
    monthly_data = db.session.execute("SELECT month, running_income, running_expense FROM monthly_running_totals WHERE user_id = %s", (current_user.id,)).fetchall()
    # Export to CSV/PDF
    if request.args.get('export') == 'csv':
        df = pd.DataFrame(monthly_data, columns=['Month', 'Income', 'Expense'])
        output = io.BytesIO()
        df.to_csv(output, index=False)
        output.seek(0)
        return send_file(output, mimetype='text/csv', as_attachment=True, download_name='report.csv')
    elif request.args.get('export') == 'pdf':
        buffer = io.BytesIO()
        p = canvas.Canvas(buffer)
        p.drawString(100, 750, "Monthly Report")
        # Add data...
        p.save()
        buffer.seek(0)
        return send_file(buffer, mimetype='application/pdf', as_attachment=True, download_name='report.pdf')
    return render_template('reports.html', monthly_data=monthly_data)

@bp.route('/logout')
@login_required
def logout():
    logout_user()
    return redirect(url_for('main.login'))